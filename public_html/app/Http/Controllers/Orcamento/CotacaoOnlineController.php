<?php

namespace App\Http\Controllers\Orcamento;

use App\Http\Controllers\Controller;
use App\Models\Produto;
use App\Http\Controllers\Configuracoes\WhatsAppConfigController;
use Illuminate\Http\Request;

class CotacaoOnlineController extends Controller
{
    public function index()
    {
        return view('orcamentos.cotacao-online');
    }

    /**
     * Busca produtos para o autocomplete (lubrificantes ou filtros).
     */
    public function buscarProdutos(Request $request)
    {
        $empresaId = $this->empresaId();
        $q = trim($request->q ?? '');

        if (strlen($q) < 2) {
            return response()->json(['dados' => [], 'sucesso' => true]);
        }

        $produtos = Produto::where('status', 'ativo')
            ->where(function ($query) use ($q) {
                $query->where('titulo', 'like', "%{$q}%")
                      ->orWhere('codigo_interno', 'like', "%{$q}%")
                      ->orWhere('codigo_fabricante', 'like', "%{$q}%")
                      ->orWhere('ean', 'like', "%{$q}%")
                      ->orWhereHas('similares', fn($s) =>
                          $s->where('codigo_fabricante', 'like', "%{$q}%")
                      );
            })
            ->with([
                'marca',
                'estoques' => fn($e) => $e->where('empresa_id', $empresaId),
            ])
            ->limit(25)
            ->get()
            ->map(fn($p) => [
                'id'          => $p->id,
                'titulo'      => $p->titulo,
                'marca'       => $p->marca?->nome,
                'preco_venda' => (float) $p->preco_venda,
                'estoque'     => round((float) $p->estoques->sum('quantidade'), 2),
            ]);

        return response()->json(['dados' => $produtos->values()->all(), 'sucesso' => true]);
    }

    /**
     * Calcula os totais e envia a mensagem via WhatsApp.
     */
    public function enviar(Request $request)
    {
        $request->validate([
            'whatsapp'                   => ['required', 'string'],
            'lubrificantes'              => ['required', 'array', 'min:1'],
            'lubrificantes.*.produto_id' => ['required', 'exists:produto,id'],
            'lubrificantes.*.quantidade' => ['required', 'numeric', 'min:0.01'],
            'filtros'                    => ['nullable', 'array'],
            'filtros.*.produto_id'       => ['required_with:filtros', 'exists:produto,id'],
            'filtros.*.quantidade'       => ['required_with:filtros', 'numeric', 'min:0.01'],
        ]);

        // ── Carrega produtos ────────────────────────────────────────────────
        $lubIds    = collect($request->lubrificantes)->pluck('produto_id')->unique();
        $filtroIds = collect($request->filtros ?? [])->pluck('produto_id')->unique();
        $todoIds   = $lubIds->merge($filtroIds)->unique();

        $produtos = Produto::whereIn('id', $todoIds)->get()->keyBy('id');

        // ── Calcula total dos filtros (fixo para todas as opções) ───────────
        $filtrosDetalhes  = [];
        $filtrosTotalGeral = 0.0;

        foreach ($request->filtros ?? [] as $item) {
            $produto = $produtos[$item['produto_id']] ?? null;
            if (! $produto) continue;
            $sub = (float) $produto->preco_venda * (float) $item['quantidade'];
            $filtrosTotalGeral += $sub;
            $filtrosDetalhes[] = [
                'titulo'     => $produto->titulo,
                'quantidade' => (float) $item['quantidade'],
                'preco'      => (float) $produto->preco_venda,
                'subtotal'   => $sub,
            ];
        }

        // ── Calcula total de cada lubrificante ─────────────────────────────
        $lubrificantes = [];
        foreach ($request->lubrificantes as $item) {
            $produto = $produtos[$item['produto_id']] ?? null;
            if (! $produto) continue;
            $sub = (float) $produto->preco_venda * (float) $item['quantidade'];
            $lubrificantes[] = [
                'titulo'     => $produto->titulo,
                'quantidade' => (float) $item['quantidade'],
                'preco'      => (float) $produto->preco_venda,
                'subtotal'   => $sub,
                'total'      => $sub + $filtrosTotalGeral,
            ];
        }

        // ── Monta mensagem ─────────────────────────────────────────────────
        $mensagem = $this->montarMensagem($lubrificantes, $filtrosDetalhes, $request->observacao);

        // ── Retorna preview (sem envio) ou envia ───────────────────────────
        if ($request->boolean('apenas_preview')) {
            return $this->jsonSucesso('Preview gerado.', [
                'mensagem'     => $mensagem,
                'lubrificantes'=> $lubrificantes,
                'filtros'      => $filtrosDetalhes,
                'filtros_total'=> $filtrosTotalGeral,
            ]);
        }

        // Envio via WhatsApp (ZPRO)
        $enviado = WhatsAppConfigController::enviar($this->empresaId(), $request->whatsapp, $mensagem);

        if ($enviado) {
            return $this->jsonSucesso('Cotação enviada com sucesso pelo WhatsApp! ✅', [
                'mensagem' => $mensagem,
            ]);
        }

        // WhatsApp falhou — retorna mensagem para copiar
        return $this->jsonSucesso('WhatsApp não configurado. Copie a mensagem abaixo. 📋', [
            'mensagem' => $mensagem,
            'fallback' => true,
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function montarMensagem(array $lubrificantes, array $filtros, ?string $obs): string
    {
        $linhas = [];

        $linhas[] = "🔧 *COTAÇÃO DE TROCA DE ÓLEO*";
        $linhas[] = "";

        if (count($lubrificantes) === 1) {
            $l = $lubrificantes[0];
            $linhas[] = "📦 *{$l['titulo']}*";
            $linhas[] = "💰 Valor total: *R$ " . number_format($l['total'], 2, ',', '.') . "*";
        } else {
            $linhas[] = "📦 *Opções disponíveis em estoque:*";
            $linhas[] = "";
            foreach ($lubrificantes as $l) {
                $linhas[] = "• {$l['titulo']} — *R$ " . number_format($l['total'], 2, ',', '.') . "*";
            }
        }

        if (count($filtros) > 0) {
            $linhas[] = "";
            $nomesFiltros = collect($filtros)->pluck('titulo')->implode(', ');
            $linhas[] = "_✅ Valores já incluem: {$nomesFiltros}._";
        }

        if ($obs) {
            $linhas[] = "";
            $linhas[] = "📝 {$obs}";
        }

        $linhas[] = "";
        $linhas[] = "Entre em contato para agendar! 😊";

        return implode("\n", $linhas);
    }
}
