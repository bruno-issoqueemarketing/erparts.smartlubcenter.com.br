<?php

namespace App\Http\Controllers\Financeiro;

use App\Http\Controllers\Controller;
use App\Models\ContaBancaria;
use App\Models\Empresa;
use Illuminate\Http\Request;

class ContasBancariasController extends Controller
{
    // Lista de bancos brasileiros (código BACEN - nome)
    public static function listaBancos(): array
    {
        return [
            '001' => '001 - Banco do Brasil',
            '003' => '003 - Banco da Amazônia',
            '004' => '004 - Banco do Nordeste',
            '021' => '021 - Banestes',
            '025' => '025 - Banco Alfa',
            '033' => '033 - Santander',
            '036' => '036 - Banco Bradesco BBI',
            '041' => '041 - Banrisul',
            '047' => '047 - Banco do Estado de Sergipe',
            '069' => '069 - Banco Crefisa',
            '070' => '070 - BRB - Banco de Brasília',
            '077' => '077 - Inter',
            '082' => '082 - Banco Topázio',
            '084' => '084 - Uniprime Norte do Paraná',
            '085' => '085 - Cecred / Ailos',
            '097' => '097 - Credisis',
            '099' => '099 - Uniprime Central',
            '104' => '104 - Caixa Econômica Federal',
            '121' => '121 - Banco Agibank',
            '133' => '133 - Cresol Confederação',
            '136' => '136 - Unicred do Brasil',
            '197' => '197 - Stone Pagamentos',
            '208' => '208 - BTG Pactual',
            '212' => '212 - Banco Original',
            '218' => '218 - Banco BS2',
            '224' => '224 - Banco Fibra',
            '237' => '237 - Bradesco',
            '243' => '243 - Banco Master',
            '260' => '260 - Nubank',
            '290' => '290 - PagSeguro Internet',
            '301' => '301 - Dock',
            '318' => '318 - Banco BMG',
            '323' => '323 - Mercado Pago',
            '336' => '336 - C6 Bank',
            '341' => '341 - Itaú',
            '348' => '348 - XP Inc.',
            '364' => '364 - Gerencianet / Efí',
            '380' => '380 - PicPay',
            '389' => '389 - Banco Mercantil do Brasil',
            '394' => '394 - Banco Bradesco Financiamentos',
            '399' => '399 - Kirton Bank',
            '403' => '403 - Cora',
            '404' => '404 - Sumup',
            '412' => '412 - Banco Capital',
            '422' => '422 - Banco Safra',
            '505' => '505 - Banco Credit Suisse',
            '600' => '600 - Banco Luso Brasileiro',
            '604' => '604 - Banco Industrial',
            '610' => '610 - Banco VR',
            '611' => '611 - Banco Paulista',
            '612' => '612 - Banco Guanabara',
            '623' => '623 - Banco Pan',
            '630' => '630 - Smartbank',
            '633' => '633 - Banco Rendimento',
            '637' => '637 - Banco Sofisa',
            '643' => '643 - Banco Pine',
            '652' => '652 - Itaú Unibanco Holding',
            '653' => '653 - Banco Indusval',
            '654' => '654 - Banco Digimais',
            '655' => '655 - Banco Votorantim / BV',
            '707' => '707 - Banco Daycoval',
            '712' => '712 - Banco Ourinvest',
            '735' => '735 - Neon Pagamentos',
            '741' => '741 - Banco Ribeirão Preto',
            '743' => '743 - Banco Semear',
            '745' => '745 - Citibank Brasil',
            '748' => '748 - Sicredi',
            '752' => '752 - Banco BNP Paribas',
            '756' => '756 - Sicoob / Bancoob',
            '757' => '757 - Banco KEB Hana',
        ];
    }

    // ── Listagem ──────────────────────────────────────────────────────────────

    public function index()
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $contas = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', $empresasIds)
            ->with('empresa')
            ->orderBy('empresa_id')
            ->orderBy('titulo')
            ->get();

        $empresas = auth()->user()->empresas->sortBy('nome_fantasia');
        $bancos   = self::listaBancos();

        return view('financeiro.contas-bancarias.index', compact('contas', 'empresas', 'bancos'));
    }

    // ── Criar ─────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $request->validate([
            'empresa_id'          => ['required', 'integer', 'in:' . $empresasIds->implode(',')],
            'titulo'              => ['required', 'string', 'max:100'],
            'banco'               => ['nullable', 'string', 'max:100'],
            'agencia'             => ['nullable', 'string', 'max:20'],
            'conta'               => ['nullable', 'string', 'max:30'],
            'nome_titular'        => ['nullable', 'string', 'max:100'],
            'pix_tipo'            => ['nullable', 'in:cnpj,cpf,telefone,email,aleatoria'],
            'pix_chave'           => ['nullable', 'string', 'max:150'],
            'ativo'               => ['boolean'],
            'permite_boleto'      => ['boolean'],
            'habilitar_pix_vendas'=> ['boolean'],
        ]);

        ContaBancaria::withoutTenantScope()->create([
            'empresa_id'           => $request->empresa_id,
            'titulo'               => $request->titulo,
            'banco'                => $request->banco,
            'agencia'              => $request->agencia,
            'conta'                => $request->conta,
            'nome_titular'         => $request->nome_titular,
            'pix_tipo'             => $request->pix_tipo,
            'pix_chave'            => $request->pix_chave,
            'ativo'                => $request->boolean('ativo', true),
            'permite_boleto'       => $request->boolean('permite_boleto', false),
            'habilitar_pix_vendas' => $request->boolean('habilitar_pix_vendas', false),
        ]);

        return $this->jsonSucesso('Conta bancária cadastrada com sucesso!');
    }

    // ── Dados para edição ─────────────────────────────────────────────────────

    public function show(int $id)
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $conta = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', $empresasIds)
            ->findOrFail($id);

        return $this->jsonSucesso('Conta carregada.', [
            'id'                   => $conta->id,
            'empresa_id'           => $conta->empresa_id,
            'titulo'               => $conta->titulo,
            'banco'                => $conta->banco,
            'agencia'              => $conta->agencia,
            'conta'                => $conta->conta,
            'nome_titular'         => $conta->nome_titular,
            'pix_tipo'             => $conta->pix_tipo,
            'pix_chave'            => $conta->pix_chave,
            'ativo'                => $conta->ativo,
            'permite_boleto'       => $conta->permite_boleto,
            'habilitar_pix_vendas' => $conta->habilitar_pix_vendas,
        ]);
    }

    // ── Atualizar ─────────────────────────────────────────────────────────────

    public function update(Request $request, int $id)
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $conta = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', $empresasIds)
            ->findOrFail($id);

        $request->validate([
            'empresa_id'          => ['required', 'integer', 'in:' . $empresasIds->implode(',')],
            'titulo'              => ['required', 'string', 'max:100'],
            'banco'               => ['nullable', 'string', 'max:100'],
            'agencia'             => ['nullable', 'string', 'max:20'],
            'conta'               => ['nullable', 'string', 'max:30'],
            'nome_titular'        => ['nullable', 'string', 'max:100'],
            'pix_tipo'            => ['nullable', 'in:cnpj,cpf,telefone,email,aleatoria'],
            'pix_chave'           => ['nullable', 'string', 'max:150'],
            'ativo'               => ['boolean'],
            'permite_boleto'      => ['boolean'],
            'habilitar_pix_vendas'=> ['boolean'],
        ]);

        $conta->update([
            'empresa_id'           => $request->empresa_id,
            'titulo'               => $request->titulo,
            'banco'                => $request->banco,
            'agencia'              => $request->agencia,
            'conta'                => $request->conta,
            'nome_titular'         => $request->nome_titular,
            'pix_tipo'             => $request->pix_tipo,
            'pix_chave'            => $request->pix_chave,
            'ativo'                => $request->boolean('ativo', true),
            'permite_boleto'       => $request->boolean('permite_boleto', false),
            'habilitar_pix_vendas' => $request->boolean('habilitar_pix_vendas', false),
        ]);

        return $this->jsonSucesso('Conta bancária atualizada com sucesso!');
    }

    // ── Excluir ───────────────────────────────────────────────────────────────

    public function destroy(int $id)
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $conta = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', $empresasIds)
            ->findOrFail($id);

        if ($conta->financeiros()->exists()) {
            return $this->jsonErro(
                'Esta conta está vinculada a lançamentos financeiros e não pode ser excluída.'
            );
        }

        $conta->delete();

        return $this->jsonSucesso('Conta bancária excluída com sucesso!');
    }

    // ── Toggle ativo ──────────────────────────────────────────────────────────

    public function toggleAtivo(int $id)
    {
        $empresasIds = auth()->user()->empresas->pluck('id');

        $conta = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', $empresasIds)
            ->findOrFail($id);

        $conta->update(['ativo' => !$conta->ativo]);

        return $this->jsonSucesso(
            $conta->ativo ? 'Conta ativada.' : 'Conta desativada.',
            ['ativo' => $conta->ativo]
        );
    }

    // ── Buscar (Select2 para outros módulos) ──────────────────────────────────

    public function buscar(Request $request)
    {
        $termo = $request->get('q', '');

        $contas = ContaBancaria::withoutTenantScope()
            ->whereIn('empresa_id', auth()->user()->empresas->pluck('id'))
            ->where('ativo', true)
            ->where(function ($q) use ($termo) {
                $q->where('titulo', 'like', "%{$termo}%")
                  ->orWhere('banco', 'like', "%{$termo}%");
            })
            ->orderBy('titulo')
            ->limit(20)
            ->get(['id', 'titulo', 'banco', 'agencia', 'conta']);

        return response()->json([
            'results' => $contas->map(fn($c) => [
                'id'   => $c->id,
                'text' => "{$c->titulo} — Ag.{$c->agencia} / C.{$c->conta}",
            ]),
        ]);
    }
}
