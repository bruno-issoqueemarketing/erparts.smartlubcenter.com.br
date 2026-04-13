<?php

namespace App\Http\Controllers\Garantia;

use App\Http\Controllers\Controller;
use App\Models\Garantia;
use App\Models\GarantiaImagem;
use App\Models\Pdv;
use App\Models\PdvProduto;
use App\Models\OrdemServico;
use App\Models\Compra;
use App\Models\Financeiro;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GarantiaController extends Controller
{
    // ── Lista ────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = Garantia::with(['cliente', 'produto', 'usuario'])
            ->where('empresa_id', $empresaId)
            ->orderBy('created_at', 'desc');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhere('motivo', 'like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) =>
                      $c->where('nome_completo', 'like', "%{$busca}%")
                        ->orWhere('razao_social', 'like', "%{$busca}%")
                  )
                  ->orWhereHas('produto', fn($p) =>
                      $p->where('titulo', 'like', "%{$busca}%")
                  );
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        $garantias = $query->paginate(20)->withQueryString();

        $totaisPorStatus = Garantia::where('empresa_id', $empresaId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('garantias.index', compact('garantias', 'totaisPorStatus'));
    }

    // ── Formulário de Abertura ────────────────────────────────────────────────

    public function create()
    {
        return view('garantias.create');
    }

    // ── Buscar Origem (PDV / OS / Compra) — AJAX ─────────────────────────────

    public function buscarOrigem(Request $request)
    {
        $tipo  = $request->tipo  ?? 'venda'; // venda | compra
        $busca = trim($request->busca ?? '');

        if (strlen($busca) < 2) {
            return $this->jsonErro('Digite ao menos 2 caracteres para buscar.');
        }

        $empresaId = $this->empresaId();

        if ($tipo === 'venda') {
            // Busca em PDV
            $pdv = Pdv::with(['cliente', 'produtos.produto'])
                ->where('empresa_id', $empresaId)
                ->where('status', 'finalizado')
                ->where(function ($q) use ($busca) {
                    $q->where('numero', 'like', "%{$busca}%")
                      ->orWhereHas('cliente', fn($c) =>
                          $c->where('nome_completo', 'like', "%{$busca}%")
                            ->orWhere('razao_social', 'like', "%{$busca}%")
                            ->orWhereRaw("REPLACE(REPLACE(cpf,'.',''),'-','') LIKE ?", ["%".preg_replace('/\D/','',$busca)."%"])
                      );
                })
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(fn($p) => [
                    'id'          => $p->id,
                    'origem'      => 'pdv',
                    'numero'      => $p->numero,
                    'data'        => $p->created_at?->format('d/m/Y H:i'),
                    'valor_total' => $p->valor_total,
                    'cliente'     => $p->cliente ? [
                        'id'   => $p->cliente->id,
                        'nome' => $p->cliente->razao_social ?? $p->cliente->nome_completo,
                    ] : null,
                    'produtos'    => $p->produtos->map(fn($i) => [
                        'id'              => $i->produto_id,
                        'titulo'          => $i->produto?->titulo ?? '—',
                        'quantidade'      => $i->quantidade,
                        'preco_unitario'  => $i->preco_unitario,
                        'subtotal'        => $i->subtotal,
                    ])->values(),
                ]);

            // Busca em OS
            $os = OrdemServico::with(['cliente', 'produtos.produto'])
                ->where('empresa_id', $empresaId)
                ->where(function ($q) use ($busca) {
                    $q->where('numero', 'like', "%{$busca}%")
                      ->orWhereHas('cliente', fn($c) =>
                          $c->where('nome_completo', 'like', "%{$busca}%")
                            ->orWhere('razao_social', 'like', "%{$busca}%")
                            ->orWhereRaw("REPLACE(REPLACE(cpf,'.',''),'-','') LIKE ?", ["%".preg_replace('/\D/','',$busca)."%"])
                      );
                })
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(fn($o) => [
                    'id'          => $o->id,
                    'origem'      => 'os',
                    'numero'      => $o->numero,
                    'data'        => $o->created_at?->format('d/m/Y H:i'),
                    'valor_total' => $o->valor_total,
                    'cliente'     => $o->cliente ? [
                        'id'   => $o->cliente->id,
                        'nome' => $o->cliente->razao_social ?? $o->cliente->nome_completo,
                    ] : null,
                    'produtos'    => $o->produtos->map(fn($i) => [
                        'id'             => $i->produto_id,
                        'titulo'         => $i->produto?->titulo ?? '—',
                        'quantidade'     => $i->quantidade,
                        'preco_unitario' => $i->preco_unitario,
                        'subtotal'       => $i->subtotal,
                    ])->values(),
                ]);

            $resultados = $pdv->merge($os)->sortByDesc('data')->values();

        } else {
            // Busca em Compras
            $resultados = Compra::with(['fornecedor', 'itens.produto'])
                ->where('empresa_id', $empresaId)
                ->where('status', 'processada')
                ->where(function ($q) use ($busca) {
                    $q->where('numero_nf', 'like', "%{$busca}%")
                      ->orWhereHas('fornecedor', fn($f) =>
                          $f->where('razao_social', 'like', "%{$busca}%")
                      );
                })
                ->orderBy('data_emissao', 'desc')
                ->limit(10)
                ->get()
                ->map(fn($c) => [
                    'id'          => $c->id,
                    'origem'      => 'compra',
                    'numero'      => $c->numero_nf,
                    'data'        => $c->data_emissao?->format('d/m/Y'),
                    'valor_total' => $c->valor_total,
                    'fornecedor'  => $c->fornecedor ? [
                        'id'   => $c->fornecedor->id,
                        'nome' => $c->fornecedor->razao_social,
                    ] : null,
                    'produtos'    => $c->itens->filter(fn($i) => $i->produto_id)->map(fn($i) => [
                        'id'             => $i->produto_id,
                        'titulo'         => $i->produto?->titulo ?? '—',
                        'quantidade'     => $i->quantidade,
                        'preco_unitario' => $i->preco_unitario,
                        'subtotal'       => $i->subtotal,
                    ])->values(),
                ]);
        }

        return $this->jsonSucesso('Resultados encontrados.', ['resultados' => $resultados]);
    }

    // ── Salvar nova Garantia ──────────────────────────────────────────────────

    public function store(Request $request)
    {
        $request->validate([
            'tipo'          => ['required', 'in:venda,compra'],
            'origem'        => ['nullable', 'in:pdv,os,compra,manual'],
            'origem_id'     => ['nullable', 'integer'],
            'cliente_id'    => ['nullable', 'exists:cliente,id'],
            'fornecedor_id' => ['nullable', 'exists:fornecedor,id'],
            'produto_id'    => ['nullable', 'exists:produto,id'],
            'quantidade'    => ['required', 'numeric', 'min:0.001'],
            'valor_produto' => ['required', 'numeric', 'min:0'],
            'motivo'        => ['required', 'string', 'min:10'],
            'observacoes'   => ['nullable', 'string'],
            'imagens.*'     => ['nullable', 'image', 'max:5120'],
        ]);

        DB::beginTransaction();
        try {
            $empresaId = $this->empresaId();

            $garantia = Garantia::create([
                'empresa_id'    => $empresaId,
                'numero'        => Garantia::proximoNumero($empresaId),
                'tipo'          => $request->tipo,
                'origem'        => $request->origem,
                'origem_id'     => $request->origem_id,
                'cliente_id'    => $request->cliente_id,
                'fornecedor_id' => $request->fornecedor_id,
                'produto_id'    => $request->produto_id,
                'usuario_id'    => auth()->id(),
                'quantidade'    => (float) $request->quantidade,
                'valor_produto' => (float) $request->valor_produto,
                'motivo'        => $request->motivo,
                'observacoes'   => $request->observacoes,
                'status'        => 'aberta',
                'data_abertura' => today(),
            ]);

            // Upload de imagens
            if ($request->hasFile('imagens')) {
                foreach ($request->file('imagens') as $arquivo) {
                    $caminho = $arquivo->store("garantias/{$empresaId}", 'public');
                    GarantiaImagem::create([
                        'garantia_id'   => $garantia->id,
                        'empresa_id'    => $empresaId,
                        'caminho'       => $caminho,
                        'nome_original' => $arquivo->getClientOriginalName(),
                        'tamanho'       => $arquivo->getSize(),
                    ]);
                }
            }

            DB::commit();

            return $this->jsonSucesso('Garantia registrada com sucesso!', [
                'id'     => $garantia->id,
                'numero' => $garantia->numero,
                'url'    => route('garantias.show', $garantia->id),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao registrar garantia: ' . $e->getMessage());
        }
    }

    // ── Detalhe ───────────────────────────────────────────────────────────────

    public function show(Garantia $garantia)
    {
        $this->autorizarEmpresa($garantia->empresa_id);
        $garantia->load(['cliente', 'fornecedor', 'produto', 'usuario', 'usuarioResolucao', 'imagens']);

        return view('garantias.show', compact('garantia'));
    }

    // ── Alterar Status ────────────────────────────────────────────────────────

    public function alterarStatus(Request $request, Garantia $garantia)
    {
        $this->autorizarEmpresa($garantia->empresa_id);
        $request->validate([
            'status' => ['required', 'in:aberta,em_analise,aprovada,reprovada,cancelada'],
        ]);

        $garantia->update(['status' => $request->status]);

        return $this->jsonSucesso('Status atualizado para: ' . Garantia::STATUS_LABELS[$request->status]);
    }

    // ── Resolver (gerar crédito, troca, etc.) ────────────────────────────────

    public function resolver(Request $request, Garantia $garantia)
    {
        $this->autorizarEmpresa($garantia->empresa_id);

        $request->validate([
            'resolucao'              => ['required', 'in:credito_cliente,troca_produto,reparo,devolucao_fornecedor,sem_cobertura'],
            'valor_credito'          => ['nullable', 'numeric', 'min:0'],
            'observacoes_resolucao'  => ['nullable', 'string'],
        ]);

        DB::beginTransaction();
        try {
            $creditoGerado = false;
            $valorCredito  = 0;

            if ($request->resolucao === 'credito_cliente' && $garantia->cliente_id) {
                $valorCredito = (float) ($request->valor_credito ?? $garantia->valor_produto);

                // Gera vale-crédito no financeiro
                Financeiro::create([
                    'empresa_id'      => $garantia->empresa_id,
                    'tipo'            => 'receber',
                    'origem'          => 'garantia',
                    'origem_id'       => $garantia->id,
                    'cliente_id'      => $garantia->cliente_id,
                    'descricao'       => "Crédito de Garantia #{$garantia->numero} — {$garantia->produto?->titulo}",
                    'valor'           => $valorCredito,
                    'data_emissao'    => today(),
                    'data_vencimento' => today()->addYear(),
                    'status'          => 'pago',
                ]);

                // Atualiza saldo_vale_credito do cliente
                Cliente::where('id', $garantia->cliente_id)
                    ->increment('saldo_vale_credito', $valorCredito);

                $creditoGerado = true;
            }

            $garantia->update([
                'status'                 => 'resolvida',
                'resolucao'              => $request->resolucao,
                'credito_gerado'         => $creditoGerado,
                'valor_credito'          => $valorCredito,
                'data_resolucao'         => now(),
                'usuario_resolucao_id'   => auth()->id(),
                'observacoes_resolucao'  => $request->observacoes_resolucao,
            ]);

            DB::commit();

            $msg = 'Garantia resolvida!';
            if ($creditoGerado) {
                $msg .= ' Crédito de R$ ' . number_format($valorCredito, 2, ',', '.') . ' gerado para o cliente.';
            }

            return $this->jsonSucesso($msg, ['garantia' => $garantia->fresh()]);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro ao resolver garantia: ' . $e->getMessage());
        }
    }

    // ── Upload de imagem adicional ────────────────────────────────────────────

    public function uploadImagem(Request $request, Garantia $garantia)
    {
        $this->autorizarEmpresa($garantia->empresa_id);
        $request->validate(['imagem' => ['required', 'image', 'max:5120']]);

        $arquivo = $request->file('imagem');
        $caminho = $arquivo->store("garantias/{$garantia->empresa_id}", 'public');

        $imagem = GarantiaImagem::create([
            'garantia_id'   => $garantia->id,
            'empresa_id'    => $garantia->empresa_id,
            'caminho'       => $caminho,
            'nome_original' => $arquivo->getClientOriginalName(),
            'tamanho'       => $arquivo->getSize(),
        ]);

        return $this->jsonSucesso('Imagem enviada.', ['url' => asset('storage/' . $caminho), 'id' => $imagem->id]);
    }

    // ── Excluir imagem ────────────────────────────────────────────────────────

    public function excluirImagem(GarantiaImagem $imagem)
    {
        $this->autorizarEmpresa($imagem->empresa_id);
        Storage::disk('public')->delete($imagem->caminho);
        $imagem->delete();
        return $this->jsonSucesso('Imagem removida.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
