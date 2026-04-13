<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Configuracoes\WhatsAppConfigController;
use App\Models\Cliente;
use App\Models\ClienteContato;
use App\Models\Encomenda;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Notificacao;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EncomendaController extends Controller
{
    // ── Lista / índice ────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = Encomenda::with(['produto.marca', 'produto.imagemPrincipal', 'produto.imagens', 'cliente', 'usuario'])
            ->where('empresa_id', $empresaId)
            ->orderByRaw("FIELD(status, 'aguardando', 'comprado', 'cancelado')")
            ->orderBy('prioridade', 'desc')
            ->orderBy('created_at', 'desc');

        // ── Filtros ───────────────────────────────────────────────────────────

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('marca_id')) {
            $query->whereHas('produto', fn($q) => $q->where('marca_id', $request->marca_id));
        }

        if ($request->filled('cliente_id')) {
            $query->where('cliente_id', $request->cliente_id);
        }

        if ($request->filled('codigo_interno')) {
            $query->whereHas('produto', fn($q) =>
                $q->where('codigo_interno', 'like', '%' . $request->codigo_interno . '%')
            );
        }

        if ($request->filled('codigo_fabricante')) {
            $query->whereHas('produto', fn($q) =>
                $q->where('codigo_fabricante', 'like', '%' . $request->codigo_fabricante . '%')
            );
        }

        if ($request->filled('titulo')) {
            $query->whereHas('produto', fn($q) =>
                $q->where('titulo', 'like', '%' . $request->titulo . '%')
            );
        }

        // Período
        if ($request->filled('periodo')) {
            match ($request->periodo) {
                'hoje'    => $query->whereDate('encomenda.created_at', today()),
                'semana'  => $query->whereBetween('encomenda.created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                'mes'     => $query->whereMonth('encomenda.created_at', now()->month)
                                   ->whereYear('encomenda.created_at', now()->year),
                default   => null,
            };
        } elseif ($request->filled('data_inicio') && $request->filled('data_fim')) {
            $query->whereBetween('encomenda.created_at', [
                $request->data_inicio . ' 00:00:00',
                $request->data_fim    . ' 23:59:59',
            ]);
        }

        // Stats para o topo
        $stats = [
            'aguardando' => Encomenda::where('empresa_id', $empresaId)->where('status', 'aguardando')->count(),
            'comprado'   => Encomenda::where('empresa_id', $empresaId)->where('status', 'comprado')->whereDate('comprado_em', today())->count(),
            'cancelado'  => Encomenda::where('empresa_id', $empresaId)->where('status', 'cancelado')->count(),
            'prioritario'=> Encomenda::where('empresa_id', $empresaId)->where('status', 'aguardando')->where('prioridade', true)->count(),
        ];

        $marcas     = Marca::orderBy('nome')->get(['id', 'nome']);
        $categorias = Categoria::orderBy('nome')->get(['id', 'nome']);
        $encomendas = $query->paginate(20)->withQueryString();

        // Cliente selecionado no filtro (para o select2 pré-popular)
        $clienteFiltro = $request->filled('cliente_id')
            ? Cliente::find($request->cliente_id, ['id', 'nome_completo', 'razao_social', 'nome_fantasia'])
            : null;

        return view('compras.encomendas.index', compact('encomendas', 'stats', 'marcas', 'categorias', 'clienteFiltro'));
    }

    // ── Registrar nova encomenda ──────────────────────────────────────────────

    public function store(Request $request)
    {
        $request->validate([
            'produto_id'  => ['required', 'exists:produto,id'],
            'quantidade'  => ['required', 'numeric', 'min:0.001'],
            'observacao'  => ['nullable', 'string', 'max:1000'],
            'cliente_id'  => ['nullable', 'exists:cliente,id'],
            'prioridade'  => ['nullable', 'boolean'],
        ]);

        $empresaId = $this->empresaId();

        $encomenda = Encomenda::create([
            'empresa_id' => $empresaId,
            'produto_id' => $request->produto_id,
            'cliente_id' => $request->cliente_id ?: null,
            'usuario_id' => auth()->id(),
            'quantidade' => $request->quantidade,
            'observacao' => $request->observacao,
            'status'     => 'aguardando',
            'prioridade' => $request->boolean('prioridade'),
        ]);

        $encomenda->load(['produto.marca', 'produto.imagemPrincipal', 'cliente']);

        return $this->jsonSucesso('Encomenda registrada com sucesso!', [
            'id' => $encomenda->id,
        ]);
    }

    // ── Marcar como Comprado ──────────────────────────────────────────────────

    public function marcarComprado(Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);

        if ($encomenda->status !== 'aguardando') {
            return $this->jsonErro('Esta encomenda não está aguardando compra.');
        }

        $encomenda->update([
            'status'      => 'comprado',
            'comprado_em' => now(),
            'comprado_por'=> auth()->id(),
        ]);

        // Notifica todos os usuários da empresa
        $link = route('compras.encomendas.index', ['status' => 'comprado']);
        Notificacao::dispararParaEmpresa(
            $encomenda->empresa_id,
            'compras',
            '✅ Produto comprado',
            "O produto \"{$encomenda->produto->titulo}\" foi marcado como comprado." .
            ($encomenda->cliente ? " Cliente: {$encomenda->cliente->nome_exibicao}" : ''),
            $link
        );

        return $this->jsonSucesso('Produto marcado como comprado! Notificação enviada.');
    }

    // ── Cancelar ──────────────────────────────────────────────────────────────

    public function cancelar(Request $request, Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);

        $request->validate([
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        if ($encomenda->status === 'cancelado') {
            return $this->jsonErro('Esta encomenda já está cancelada.');
        }

        $encomenda->update([
            'status'           => 'cancelado',
            'cancelado_em'     => now(),
            'cancelado_por'    => auth()->id(),
            'cancelado_motivo' => $request->motivo,
        ]);

        return $this->jsonSucesso('Encomenda cancelada.');
    }

    // ── Reativar (cancelado → aguardando) ────────────────────────────────────

    public function reativar(Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);

        if ($encomenda->status !== 'cancelado') {
            return $this->jsonErro('Apenas encomendas canceladas podem ser reativadas.');
        }

        $encomenda->update([
            'status'           => 'aguardando',
            'cancelado_em'     => null,
            'cancelado_por'    => null,
            'cancelado_motivo' => null,
        ]);

        return $this->jsonSucesso('Encomenda reativada.');
    }

    // ── Toggle prioridade ─────────────────────────────────────────────────────

    public function togglePrioridade(Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);
        $encomenda->update(['prioridade' => !$encomenda->prioridade]);

        return $this->jsonSucesso(
            $encomenda->prioridade ? 'Marcado como prioritário.' : 'Prioridade removida.',
            ['prioridade' => $encomenda->prioridade]
        );
    }

    // ── Enviar WhatsApp ───────────────────────────────────────────────────────

    public function enviarWhatsapp(Request $request, Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);

        $request->validate([
            'numero'   => ['required', 'string'],
            'mensagem' => ['required', 'string', 'max:2000'],
        ]);

        $encomenda->load(['produto.imagens', 'produto.marca']);

        $numero   = $request->numero;
        $mensagem = $request->mensagem;
        $enviou   = false;

        // Tenta enviar com imagem se o produto tiver
        $imagem = $encomenda->produto->imagens->first();
        if ($imagem) {
            $caminho = storage_path('app/public/' . ltrim($imagem->url, '/'));
            $enviou  = WhatsAppConfigController::enviarMidia(
                $encomenda->empresa_id,
                $numero,
                $caminho,
                basename($caminho),
                $mensagem
            );
        } else {
            $enviou = WhatsAppConfigController::enviar($encomenda->empresa_id, $numero, $mensagem);
        }

        if (!$enviou) {
            return $this->jsonErro('Falha ao enviar WhatsApp. Verifique a configuração da integração.');
        }

        $encomenda->update(['notificado_whatsapp_em' => now()]);

        return $this->jsonSucesso('Mensagem enviada via WhatsApp!');
    }

    // ── Buscar produto (select2 AJAX) ─────────────────────────────────────────

    public function buscarProduto(Request $request)
    {
        $q = $request->q ?? '';

        $produtos = Produto::where('status', 'ativo')
            ->where(function ($query) use ($q) {
                $query->where('titulo', 'like', "%{$q}%")
                      ->orWhere('codigo_interno', 'like', "%{$q}%")
                      ->orWhere('codigo_fabricante', 'like', "%{$q}%");
            })
            ->with('marca')
            ->limit(20)
            ->get(['id', 'titulo', 'codigo_interno', 'codigo_fabricante', 'marca_id', 'preco_venda'])
            ->map(fn($p) => [
                'id'                => $p->id,
                'text'              => $p->titulo,
                'codigo_interno'    => $p->codigo_interno,
                'codigo_fabricante' => $p->codigo_fabricante,
                'marca'             => $p->marca?->nome,
                'preco_venda'       => $p->preco_venda,
            ]);

        return response()->json(['results' => $produtos]);
    }

    // ── Buscar cliente (select2 AJAX) ─────────────────────────────────────────

    public function buscarCliente(Request $request)
    {
        $q = $request->q ?? '';

        $clientes = Cliente::where(function ($query) use ($q) {
                $query->where('nome_completo', 'like', "%{$q}%")
                      ->orWhere('razao_social', 'like', "%{$q}%")
                      ->orWhere('nome_fantasia', 'like', "%{$q}%")
                      ->orWhere('cnpj', 'like', "%{$q}%");
            })
            ->where('status', 'ativo')
            ->with(['contatos' => fn($q) => $q->where('tipo', 'whatsapp')])
            ->limit(20)
            ->get(['id', 'tipo_pessoa', 'nome_completo', 'razao_social', 'nome_fantasia'])
            ->map(fn($c) => [
                'id'        => $c->id,
                'text'      => $c->nome_exibicao,
                'whatsapp'  => $c->contatos->first()?->valor,
            ]);

        return response()->json(['results' => $clientes]);
    }

    // ── Dados de uma encomenda (para modal de WhatsApp) ───────────────────────

    public function dadosWhatsapp(Encomenda $encomenda)
    {
        $this->autorizarEmpresa($encomenda->empresa_id);

        $encomenda->load(['produto.marca', 'produto.imagens', 'cliente.contatos']);

        $produto  = $encomenda->produto;
        $cliente  = $encomenda->cliente;
        $whatsapp = $cliente?->contatos->firstWhere('tipo', 'whatsapp')?->valor;

        // Gera mensagem padrão
        $msg = "Olá" . ($cliente ? ", *{$cliente->nome_exibicao}*" : "") . "! 👋\n\n";
        $msg .= "Sua peça chegou e está disponível para retirada! 🎉\n\n";
        $msg .= "*Produto:* {$produto->titulo}\n";
        if ($produto->codigo_fabricante) {
            $msg .= "*Código:* {$produto->codigo_fabricante}\n";
        }
        if ($produto->marca) {
            $msg .= "*Marca:* {$produto->marca->nome}\n";
        }
        if ($produto->preco_venda) {
            $msg .= "*Valor:* R$ " . number_format($produto->preco_venda, 2, ',', '.') . "\n";
        }
        $msg .= "\nAguardamos sua visita! 😊";

        return $this->jsonSucesso('Dados carregados.', [
            'produto' => [
                'id'                => $produto->id,
                'titulo'            => $produto->titulo,
                'codigo_fabricante' => $produto->codigo_fabricante,
                'marca'             => $produto->marca?->nome,
                'preco_venda'       => $produto->preco_venda,
                'imagem_url'        => $produto->imagens->first()
                    ? (str_starts_with($produto->imagens->first()->url, 'http')
                        ? $produto->imagens->first()->url
                        : url('/' . ltrim($produto->imagens->first()->url, '/')))
                    : null,
            ],
            'cliente' => $cliente ? [
                'id'       => $cliente->id,
                'nome'     => $cliente->nome_exibicao,
                'whatsapp' => $whatsapp,
            ] : null,
            'mensagem_padrao' => $msg,
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
