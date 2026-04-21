<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\OrdemServico;
use App\Models\Pdv;
use App\Models\Orcamento;
use App\Models\Devolucao;
use App\Models\Garantia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Pagination\LengthAwarePaginator;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::orderBy('nome_completo');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('nome_completo', 'like', "%{$busca}%")
                  ->orWhere('razao_social',  'like', "%{$busca}%")
                  ->orWhere('cpf',           'like', "%{$busca}%")
                  ->orWhere('cnpj',          'like', "%{$busca}%")
                  ->orWhereHas('contatos', fn($c) => $c->where('valor', 'like', "%{$busca}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $clientes = $query->with('contatos')->paginate(15)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function store(Request $request)
    {
        $request->validate($this->regras($request));

        $cliente = Cliente::create($this->prepararDados($request));

        $this->salvarContatos($cliente, $request);
        $this->salvarEndereco($cliente, $request);

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Cliente cadastrado com sucesso!', [
                'id'   => $cliente->id,
                'text' => $cliente->nome_completo ?? $cliente->razao_social,
            ], 201);
        }

        return $this->comSucesso('Cliente cadastrado com sucesso!', 'clientes.index');
    }

    public function show(Cliente $cliente)
    {
        if (request()->expectsJson()) {
            $cliente->load(['contatos', 'enderecos']);

            $contatos = $cliente->contatos->keyBy('tipo');
            $endereco = $cliente->enderecos->where('principal', true)->first()
                     ?? $cliente->enderecos->first();

            return $this->jsonSucesso('Cliente carregado.', [
                'id'                     => $cliente->id,
                'tipo_pessoa'            => $cliente->tipo_pessoa,
                'status'                 => $cliente->status,
                'nome_completo'          => $cliente->nome_completo,
                'razao_social'           => $cliente->razao_social,
                'nome_fantasia'          => $cliente->nome_fantasia,
                'apelido'                => $cliente->apelido,
                'cpf'                    => $cliente->cpf,
                'rg'                     => $cliente->rg,
                'cnpj'                   => $cliente->cnpj,
                'inscricao_estadual'     => $cliente->inscricao_estadual,
                'sexo'                   => $cliente->sexo,
                'data_nascimento'        => $cliente->data_nascimento?->format('Y-m-d'),
                'tabela_preco_id'        => $cliente->tabela_preco_id,
                'telefone'               => $contatos->get('telefone_fixo')?->valor,
                'celular'                => $contatos->get('celular')?->valor,
                'whatsapp'               => $contatos->get('whatsapp')?->valor,
                'email'                  => $contatos->get('email')?->valor,
                'email_fiscal'           => $contatos->get('email_fiscal')?->valor,
                'cep'                    => $endereco?->cep,
                'endereco'               => $endereco?->endereco,
                'numero'                 => $endereco?->numero,
                'bairro'                 => $endereco?->bairro,
                'cidade'                 => $endereco?->cidade,
                'estado'                 => $endereco?->estado,
                'complemento'            => $endereco?->complemento,
                'ponto_referencia'       => $endereco?->ponto_referencia,
                'codigo_municipio'       => $endereco?->codigo_municipio ?? $cliente->codigo_municipio,
                'restricao'              => $cliente->restricao,
                'emissao_nota_automatica'=> $cliente->emissao_nota_automatica ? '1' : '0',
                'iss_retido'             => $cliente->iss_retido ? '1' : '0',
                'consumidor_final'       => $cliente->consumidor_final ? '1' : '0',
                'produtor_rural'         => $cliente->produtor_rural ? '1' : '0',
                'observacoes'            => $cliente->observacoes,
            ]);
        }

        $cliente->load(['veiculos', 'agendamentos' => fn($q) => $q->latest()->limit(5)]);

        return view('clientes.show', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $request->validate($this->regras($request, $cliente->id));

        $cliente->update($this->prepararDados($request));

        $this->salvarContatos($cliente, $request);
        $this->salvarEndereco($cliente, $request);

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Cliente atualizado com sucesso!');
        }

        return $this->comSucesso('Cliente atualizado com sucesso!');
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->possuiMovimentacao()) {
            return $this->jsonErro(
                'Não é possível excluir este cliente, pois ele possui vínculos financeiros.'
            );
        }

        $cliente->delete();

        return $this->jsonSucesso('Cliente excluído com sucesso!');
    }

    // ── Endpoints auxiliares ─────────────────────────────────────────────────

    public function buscar(Request $request)
    {
        $clientes = Cliente::where('status', 'ativo')
            ->where(function ($q) use ($request) {
                $termo = $request->q ?? '';
                $q->where('nome_completo', 'like', "%{$termo}%")
                  ->orWhere('razao_social', 'like', "%{$termo}%")
                  ->orWhere('cpf',  'like', "%{$termo}%")
                  ->orWhere('cnpj', 'like', "%{$termo}%");
            })
            ->with('contatos')
            ->limit(20)
            ->get()
            ->map(fn($c) => [
                'id'              => $c->id,
                'text'            => $c->nome_completo ?? $c->razao_social,
                'cpf_cnpj'        => $c->cpf ?? $c->cnpj,
                'whatsapp'        => $c->contatos->where('tipo', 'whatsapp')->first()?->valor,
                'telefone'        => $c->contatos->where('tipo', 'telefone_fixo')->first()?->valor,
                'tabela_preco_id' => $c->tabela_preco_id,
            ]);

        return response()->json(['results' => $clientes]);
    }

    public function negociacoes(Request $request, Cliente $cliente)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 20;

        $itens = collect();

        // ── Ordens de Serviço ─────────────────────────────────────────────────
        $cliente->ordensServico()
            ->with(['statusOs', 'veiculo'])
            ->where('empresa_id', $empresaId)
            ->get()
            ->each(fn($os) => $itens->push([
                'tipo'         => 'os',
                'id'           => $os->id,
                'numero'       => $os->numero,
                'data'         => $os->created_at->toIso8601String(),
                'data_fmt'     => $os->created_at->format('d/m/Y H:i'),
                'situacao'     => $os->statusOs?->nome ?? 'Sem status',
                'situacao_cor' => $os->statusOs?->cor  ?? '#9ca3af',
                'placa'        => $os->veiculo?->placa,
                'veiculo'      => $os->veiculo ? "{$os->veiculo->marca} {$os->veiculo->modelo}" : null,
                'valor_total'  => (float) $os->valor_total,
            ]));

        // ── PDV ───────────────────────────────────────────────────────────────
        $cliente->pdvs()
            ->where('empresa_id', $empresaId)
            ->get()
            ->each(function ($pdv) use ($itens) {
                [$situacao, $cor] = match($pdv->status) {
                    'finalizado' => ['Concluído', '#10b981'],
                    'cancelado'  => ['Cancelado', '#ef4444'],
                    default      => ['Aberto',    '#f59e0b'],
                };
                $itens->push([
                    'tipo'         => 'pdv',
                    'id'           => $pdv->id,
                    'numero'       => $pdv->numero,
                    'data'         => $pdv->created_at->toIso8601String(),
                    'data_fmt'     => $pdv->created_at->format('d/m/Y H:i'),
                    'situacao'     => $situacao,
                    'situacao_cor' => $cor,
                    'placa'        => null,
                    'veiculo'      => null,
                    'valor_total'  => (float) $pdv->valor_total,
                ]);
            });

        // ── Orçamentos ────────────────────────────────────────────────────────
        Orcamento::where('cliente_id', $cliente->id)
            ->where('empresa_id', $empresaId)
            ->with('veiculo')
            ->get()
            ->each(function ($orc) use ($itens) {
                [$situacao, $cor] = match($orc->status ?? 'pendente') {
                    'aprovado'  => ['Aprovado',  '#10b981'],
                    'reprovado' => ['Reprovado', '#ef4444'],
                    'expirado'  => ['Expirado',  '#9ca3af'],
                    default     => ['Pendente',  '#f59e0b'],
                };
                $itens->push([
                    'tipo'         => 'orcamento',
                    'id'           => $orc->id,
                    'numero'       => $orc->numero,
                    'data'         => $orc->created_at->toIso8601String(),
                    'data_fmt'     => $orc->created_at->format('d/m/Y H:i'),
                    'situacao'     => $situacao,
                    'situacao_cor' => $cor,
                    'placa'        => $orc->veiculo?->placa,
                    'veiculo'      => $orc->veiculo ? "{$orc->veiculo->marca} {$orc->veiculo->modelo}" : null,
                    'valor_total'  => (float) $orc->valor_total,
                ]);
            });

        // ── Devoluções ────────────────────────────────────────────────────────
        Devolucao::where('cliente_id', $cliente->id)
            ->where('empresa_id', $empresaId)
            ->get()
            ->each(fn($dev) => $itens->push([
                'tipo'         => 'devolucao',
                'id'           => $dev->id,
                'numero'       => 'DEV-' . str_pad($dev->id, 5, '0', STR_PAD_LEFT),
                'data'         => $dev->created_at->toIso8601String(),
                'data_fmt'     => $dev->created_at->format('d/m/Y H:i'),
                'situacao'     => 'Devolvido',
                'situacao_cor' => '#6b7280',
                'placa'        => null,
                'veiculo'      => null,
                'valor_total'  => (float) $dev->valor_devolvido,
            ]));

        // ── Garantias ─────────────────────────────────────────────────────────
        Garantia::where('cliente_id', $cliente->id)
            ->where('empresa_id', $empresaId)
            ->get()
            ->each(fn($gar) => $itens->push([
                'tipo'         => 'garantia',
                'id'           => $gar->id,
                'numero'       => $gar->numero ?? ('GAR-' . str_pad($gar->id, 5, '0', STR_PAD_LEFT)),
                'data'         => $gar->created_at->toIso8601String(),
                'data_fmt'     => $gar->created_at->format('d/m/Y H:i'),
                'situacao'     => Garantia::STATUS_LABELS[$gar->status] ?? $gar->status,
                'situacao_cor' => Garantia::STATUS_CORES[$gar->status]  ?? '#9ca3af',
                'placa'        => null,
                'veiculo'      => null,
                'valor_total'  => (float) $gar->valor_produto,
            ]));

        // ── Ordena e pagina ───────────────────────────────────────────────────
        $sorted    = $itens->sortByDesc('data')->values();
        $paginator = new LengthAwarePaginator(
            $sorted->forPage($page, $perPage),
            $sorted->count(),
            $perPage,
            $page,
            ['path' => $request->url()]
        );

        return $this->jsonSucesso('Negociações carregadas.', [
            'itens'      => $paginator->items(),
            'total'      => $paginator->total(),
            'pagina'     => $paginator->currentPage(),
            'paginas'    => $paginator->lastPage(),
            'por_pagina' => $perPage,
        ]);
    }

    public function detalhesNegociacao(Request $request, Cliente $cliente)
    {
        $empresaId = $this->empresaId();
        $tipo      = $request->input('tipo');
        $id        = (int) $request->input('id');

        switch ($tipo) {
            case 'os':
                $os = OrdemServico::with([
                    'statusOs', 'veiculo', 'tecnico',
                    'produtos.produto', 'servicos.servico', 'avulsos',
                ])->where('empresa_id', $empresaId)
                  ->where('cliente_id', $cliente->id)
                  ->findOrFail($id);

                $produtos = $os->produtos->map(fn($p) => [
                    'nome'     => $p->produto?->titulo ?? '—',
                    'qtd'      => $p->quantidade,
                    'preco'    => $p->preco_unitario,
                    'desconto' => $p->desconto,
                    'subtotal' => $p->subtotal,
                ]);
                $servicos = $os->servicos->map(fn($s) => [
                    'nome'     => $s->servico?->titulo ?? '—',
                    'qtd'      => $s->quantidade,
                    'preco'    => $s->preco_unitario,
                    'desconto' => $s->desconto,
                    'subtotal' => $s->subtotal,
                ]);
                $avulsos = $os->avulsos->map(fn($a) => [
                    'nome'     => $a->descricao,
                    'tipo'     => $a->tipo,
                    'qtd'      => $a->quantidade,
                    'preco'    => $a->preco_unitario,
                    'desconto' => $a->desconto,
                    'subtotal' => $a->subtotal,
                ]);

                return $this->jsonSucesso('Detalhes carregados.', [
                    'tipo'        => 'os',
                    'numero'      => $os->numero,
                    'data'        => $os->created_at->format('d/m/Y H:i'),
                    'status'      => $os->statusOs?->nome,
                    'status_cor'  => $os->statusOs?->cor ?? '#9ca3af',
                    'tecnico'     => $os->tecnico?->nome_completo,
                    'veiculo'     => $os->veiculo ? [
                        'placa'  => $os->veiculo->placa,
                        'marca'  => $os->veiculo->marca,
                        'modelo' => $os->veiculo->modelo,
                        'ano'    => $os->veiculo->ano,
                        'km'     => $os->km,
                    ] : null,
                    'produtos'    => $produtos,
                    'servicos'    => $servicos,
                    'avulsos'     => $avulsos,
                    'frete'       => (float) $os->frete,
                    'guincho'     => (float) $os->guincho,
                    'desconto_pct'=> $os->desconto_percentual,
                    'valor_total' => (float) $os->valor_total,
                    'observacoes' => $os->observacoes,
                    'link'        => route('os.show', $os->id),
                ]);

            case 'pdv':
                $pdv = Pdv::with(['produtos.produto'])
                    ->where('empresa_id', $empresaId)
                    ->where('cliente_id', $cliente->id)
                    ->findOrFail($id);

                $produtos = $pdv->produtos->map(fn($p) => [
                    'nome'     => $p->produto?->titulo ?? '—',
                    'qtd'      => $p->quantidade,
                    'preco'    => $p->preco_unitario,
                    'desconto' => $p->desconto,
                    'subtotal' => $p->subtotal,
                ]);

                return $this->jsonSucesso('Detalhes carregados.', [
                    'tipo'        => 'pdv',
                    'numero'      => $pdv->numero,
                    'data'        => $pdv->created_at->format('d/m/Y H:i'),
                    'status'      => $pdv->status,
                    'produtos'    => $produtos,
                    'desconto'    => (float) $pdv->desconto,
                    'valor_total' => (float) $pdv->valor_total,
                ]);

            case 'orcamento':
                $orc = Orcamento::with(['veiculo', 'produtos.produto', 'servicos.servico'])
                    ->where('empresa_id', $empresaId)
                    ->where('cliente_id', $cliente->id)
                    ->findOrFail($id);

                $produtos = $orc->produtos->map(fn($p) => [
                    'nome'     => $p->produto?->titulo ?? '—',
                    'qtd'      => $p->quantidade,
                    'preco'    => $p->preco_unitario,
                    'desconto' => $p->desconto,
                    'subtotal' => $p->subtotal,
                ]);
                $servicos = $orc->servicos->map(fn($s) => [
                    'nome'     => $s->servico?->titulo ?? '—',
                    'qtd'      => $s->quantidade,
                    'preco'    => $s->preco_unitario,
                    'desconto' => $s->desconto,
                    'subtotal' => $s->subtotal,
                ]);

                return $this->jsonSucesso('Detalhes carregados.', [
                    'tipo'        => 'orcamento',
                    'numero'      => $orc->numero,
                    'data'        => $orc->created_at->format('d/m/Y H:i'),
                    'status'      => $orc->status,
                    'validade'    => $orc->validade?->format('d/m/Y'),
                    'tecnico'     => $orc->tecnico?->nome_completo,
                    'veiculo'     => $orc->veiculo ? [
                        'placa'  => $orc->veiculo->placa,
                        'marca'  => $orc->veiculo->marca,
                        'modelo' => $orc->veiculo->modelo,
                    ] : null,
                    'produtos'    => $produtos,
                    'servicos'    => $servicos,
                    'valor_total' => (float) $orc->valor_total,
                    'observacoes' => $orc->detalhes ?? null,
                ]);

            case 'devolucao':
                $dev = Devolucao::with(['produtos.produto'])
                    ->where('empresa_id', $empresaId)
                    ->where('cliente_id', $cliente->id)
                    ->findOrFail($id);

                $produtos = $dev->produtos->map(fn($p) => [
                    'nome'     => $p->produto?->titulo ?? $p->descricao ?? '—',
                    'qtd'      => $p->quantidade,
                    'preco'    => $p->preco_unitario,
                    'subtotal' => $p->quantidade * $p->preco_unitario,
                ]);

                return $this->jsonSucesso('Detalhes carregados.', [
                    'tipo'            => 'devolucao',
                    'numero'          => 'DEV-' . str_pad($dev->id, 5, '0', STR_PAD_LEFT),
                    'data'            => $dev->created_at->format('d/m/Y H:i'),
                    'motivo'          => $dev->motivo,
                    'produtos'        => $produtos,
                    'valor_devolvido' => (float) $dev->valor_devolvido,
                    'codigo_autorizacao' => $dev->codigo_autorizacao,
                ]);

            case 'garantia':
                $gar = Garantia::with(['produto'])
                    ->where('empresa_id', $empresaId)
                    ->where('cliente_id', $cliente->id)
                    ->findOrFail($id);

                return $this->jsonSucesso('Detalhes carregados.', [
                    'tipo'          => 'garantia',
                    'numero'        => $gar->numero ?? ('GAR-' . str_pad($gar->id, 5, '0', STR_PAD_LEFT)),
                    'data'          => $gar->created_at->format('d/m/Y H:i'),
                    'status'        => Garantia::STATUS_LABELS[$gar->status] ?? $gar->status,
                    'status_cor'    => Garantia::STATUS_CORES[$gar->status]  ?? '#9ca3af',
                    'produto'       => $gar->produto?->titulo ?? '—',
                    'quantidade'    => $gar->quantidade,
                    'valor_produto' => (float) $gar->valor_produto,
                    'motivo'        => $gar->motivo,
                    'resolucao'     => $gar->resolucao
                                        ? (Garantia::RESOLUCAO_LABELS[$gar->resolucao] ?? $gar->resolucao)
                                        : null,
                    'observacoes'   => $gar->observacoes,
                ]);
        }

        return $this->jsonErro('Tipo inválido.');
    }

    public function lancaValeCredito(Request $request, Cliente $cliente)
    {
        $request->validate([
            'valor'     => ['required', 'numeric', 'min:0.01'],
            'descricao' => ['nullable', 'string', 'max:200'],
        ]);

        \App\Models\Financeiro::create([
            'tipo'        => 'credito_cliente',
            'cliente_id'  => $cliente->id,
            'empresa_id'  => $this->empresaId(),
            'valor'       => $request->valor,
            'descricao'   => $request->descricao ?? 'Vale crédito',
            'status'      => 'pago',
            'data_vencimento' => today(),
        ]);

        return $this->jsonSucesso('Vale crédito lançado com sucesso!');
    }

    public function consultarCnpj(Request $request)
    {
        $cnpj = preg_replace('/\D/', '', $request->cnpj ?? '');

        if (strlen($cnpj) !== 14) {
            return $this->jsonErro('CNPJ inválido.');
        }

        try {
            $res = Http::timeout(8)->get("https://brasilapi.com.br/api/cnpj/v1/{$cnpj}");

            if ($res->successful()) {
                $d = $res->json();
                return $this->jsonSucesso('CNPJ consultado.', [
                    'razao_social'  => $d['razao_social']     ?? '',
                    'nome_fantasia' => $d['nome_fantasia']     ?? '',
                    'email'         => $d['email']             ?? '',
                    'telefone'      => $d['ddd_telefone_1']    ?? '',
                    'cep'           => preg_replace('/\D/', '', $d['cep'] ?? ''),
                    'endereco'      => $d['logradouro']        ?? '',
                    'numero'        => $d['numero']            ?? '',
                    'bairro'        => $d['bairro']            ?? '',
                    'cidade'        => $d['municipio']         ?? '',
                    'estado'        => $d['uf']                ?? '',
                ]);
            }
        } catch (\Exception $e) {}

        return $this->jsonErro('Não foi possível consultar o CNPJ. Preencha manualmente.');
    }

    public function consultarCep(Request $request)
    {
        $cep = preg_replace('/\D/', '', $request->cep ?? '');

        if (strlen($cep) !== 8) {
            return $this->jsonErro('CEP inválido.');
        }

        try {
            $res = Http::timeout(6)->get("https://viacep.com.br/ws/{$cep}/json/");

            if ($res->successful() && ! isset($res->json()['erro'])) {
                $d = $res->json();
                return $this->jsonSucesso('CEP consultado.', [
                    'endereco'        => $d['logradouro']  ?? '',
                    'bairro'          => $d['bairro']      ?? '',
                    'cidade'          => $d['localidade']  ?? '',
                    'estado'          => $d['uf']          ?? '',
                    'codigo_municipio'=> $d['ibge']        ?? '',
                ]);
            }
        } catch (\Exception $e) {}

        return $this->jsonErro('CEP não encontrado.');
    }

    // ── Helpers privados ─────────────────────────────────────────────────────

    private function regras(Request $request, ?int $ignorarId = null): array
    {
        $pf = $request->tipo_pessoa === 'fisica';

        return [
            'tipo_pessoa'    => ['required', 'in:fisica,juridica'],
            'status'         => ['required', 'in:ativo,inativo'],
            'nome_completo'  => [$pf ? 'required' : 'nullable', 'string', 'max:200'],
            'razao_social'   => [!$pf ? 'required' : 'nullable', 'string', 'max:200'],
            'cpf'            => ['nullable', 'string', 'max:20'],
            'cnpj'           => ['nullable', 'string', 'max:20'],
            'email'          => ['nullable', 'email', 'max:200'],
            'whatsapp'       => ['nullable', 'string', 'max:20'],
            'telefone'       => ['nullable', 'string', 'max:20'],
            'celular'        => ['nullable', 'string', 'max:20'],
            'cep'            => ['nullable', 'string', 'max:10'],
            'data_nascimento'=> ['nullable', 'date'],
            'observacoes'    => ['nullable', 'string'],
        ];
    }

    private function prepararDados(Request $request): array
    {
        return $request->only([
            'tipo_pessoa', 'status', 'nome_completo', 'razao_social', 'nome_fantasia',
            'apelido', 'cpf', 'rg', 'cnpj', 'inscricao_estadual',
            'sexo', 'data_nascimento', 'tabela_preco_id',
            'restricao', 'emissao_nota_automatica',
            'iss_retido', 'consumidor_final', 'produtor_rural', 'observacoes',
        ]);
    }

    private function salvarContatos(Cliente $cliente, Request $request): void
    {
        $cliente->contatos()->delete();

        // Mapa: campo do formulário → valor do ENUM na tabela
        $mapa = [
            'telefone'    => 'telefone_fixo',
            'celular'     => 'celular',
            'whatsapp'    => 'whatsapp',
            'email'       => 'email',
            'email_fiscal'=> 'email_fiscal',
        ];

        foreach ($mapa as $campo => $tipo) {
            $valor = $request->input($campo);
            if ($valor !== null && $valor !== '') {
                $cliente->contatos()->create(['tipo' => $tipo, 'valor' => $valor]);
            }
        }
    }

    public function cashback(Request $request, Cliente $cliente)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 20;

        $query = \App\Models\CashbackMovimentacao::where('empresa_id', $empresaId)
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $total    = $query->count();
        $creditos = (float) (clone $query)->where('tipo', 'credito')->sum('valor');
        $debitos  = (float) (clone $query)->where('tipo', 'debito')->sum('valor');
        $saldo    = (float) $cliente->saldo_cashback;

        $itens = $query->forPage($page, $perPage)->get()->map(fn($m) => [
            'id'        => $m->id,
            'tipo'      => $m->tipo,
            'origem'    => $m->origem,
            'origem_id' => $m->origem_id,
            'valor'     => number_format($m->valor, 2, ',', '.'),
            'saldo_apos'=> number_format($m->saldo_apos, 2, ',', '.'),
            'data'      => $m->created_at?->format('d/m/Y H:i'),
        ]);

        return $this->jsonSucesso('Cashback carregado.', [
            'itens'    => $itens,
            'total'    => $total,
            'saldo'    => number_format($saldo, 2, ',', '.'),
            'creditos' => number_format($creditos, 2, ',', '.'),
            'debitos'  => number_format($debitos, 2, ',', '.'),
            'pagina'   => $page,
            'paginas'  => (int) ceil($total / $perPage),
        ]);
    }

    public function extrato(Request $request, Cliente $cliente)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 20;

        $query = \App\Models\Financeiro::where('empresa_id', $empresaId)
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('data_vencimento')
            ->orderByDesc('id');

        $total   = $query->count();
        $aberto  = (float) (clone $query)->where('status', 'aberto')->sum('valor');
        $pago    = (float) (clone $query)->where('status', 'pago')->sum('valor');

        $itens = $query->forPage($page, $perPage)->get()->map(fn($f) => [
            'id'             => $f->id,
            'tipo'           => $f->tipo,
            'origem'         => $f->origem,
            'descricao'      => $f->descricao,
            'valor'          => number_format((float) $f->valor, 2, ',', '.'),
            'status'         => $f->status,
            'data_vencimento'=> $f->data_vencimento?->format('d/m/Y'),
            'data_pagamento' => $f->data_pagamento?->format('d/m/Y'),
            'vencida'        => $f->status === 'aberto' && $f->data_vencimento?->isPast(),
        ]);

        return $this->jsonSucesso('Extrato carregado.', [
            'itens'   => $itens,
            'total'   => $total,
            'aberto'  => number_format($aberto, 2, ',', '.'),
            'pago'    => number_format($pago, 2, ',', '.'),
            'pagina'  => $page,
            'paginas' => (int) ceil($total / $perPage),
        ]);
    }

    public function agendamentos(Request $request, Cliente $cliente)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));
        $perPage   = 15;

        $query = \App\Models\Agendamento::where('empresa_id', $empresaId)
            ->where('cliente_id', $cliente->id)
            ->with(['veiculo', 'tecnico'])
            ->orderByDesc('data_agendada')
            ->orderByDesc('horario');

        $total = $query->count();
        $itens = $query->forPage($page, $perPage)->get()->map(fn($a) => [
            'id'           => $a->id,
            'data_fmt'     => $a->data_agendada?->format('d/m/Y'),
            'horario'      => $a->horario ? substr($a->horario, 0, 5) : null,
            'status'       => $a->status,
            'detalhes'     => $a->detalhes,
            'veiculo'      => $a->veiculo
                ? trim("{$a->veiculo->marca} {$a->veiculo->modelo}") . ($a->veiculo->placa ? " — {$a->veiculo->placa}" : '')
                : null,
            'tecnico'      => $a->tecnico?->nome,
        ]);

        return $this->jsonSucesso('Agendamentos carregados.', [
            'itens'   => $itens,
            'total'   => $total,
            'pagina'  => $page,
            'paginas' => (int) ceil($total / $perPage),
        ]);
    }

    private function salvarEndereco(Cliente $cliente, Request $request): void
    {
        $dados = $request->only([
            'cep', 'endereco', 'numero', 'bairro', 'cidade',
            'estado', 'complemento', 'ponto_referencia', 'codigo_municipio',
        ]);

        if (array_filter($dados)) {
            $dados['principal'] = true;
            $cliente->enderecos()->delete();
            $cliente->enderecos()->create($dados);
        }
    }
}
