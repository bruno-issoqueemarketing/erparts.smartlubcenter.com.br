<?php

namespace App\Http\Controllers\Financeiro;

use App\Http\Controllers\Controller;
use App\Models\OperadoraCartao;
use App\Models\OperadoraCartaoTaxa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperadoraCartaoController extends Controller
{
    // ── Listagem ──────────────────────────────────────────────────────────────

    public function index()
    {
        $operadoras = OperadoraCartao::with('taxas')
            ->orderBy('nome')
            ->get();

        return view('financeiro.operadoras-cartao.index', compact('operadoras'));
    }

    // ── Criar ─────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $request->validate([
            'nome'               => ['required', 'string', 'max:80'],
            'taxa_debito'        => ['required', 'numeric', 'min:0', 'max:100'],
            'taxa_credito_vista' => ['required', 'numeric', 'min:0', 'max:100'],
            'taxa_credito'       => ['required', 'array', 'min:11'],
            'taxa_credito.*'     => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($request) {
            $operadora = OperadoraCartao::create(['nome' => $request->nome]);
            $this->salvarTaxas($operadora, $request);
        });

        return $this->jsonSucesso('Operadora cadastrada com sucesso!');
    }

    // ── Dados para edição ─────────────────────────────────────────────────────

    public function show(OperadoraCartao $operadora)
    {
        $operadora->load('taxas');

        $idx = $operadora->taxas->keyBy(fn($t) => $t->tipo . '_' . $t->parcelas);

        return $this->jsonSucesso('Operadora carregada.', [
            'id'                 => $operadora->id,
            'nome'               => $operadora->nome,
            'ativo'              => $operadora->ativo,
            'taxa_debito'        => (float) ($idx->get('debito_1')?->taxa_percentual ?? 0),
            'taxa_credito_vista' => (float) ($idx->get('credito_vista_1')?->taxa_percentual ?? 0),
            'taxa_credito'       => collect(range(2, 12))->mapWithKeys(fn($p) => [
                (string) $p => (float) ($idx->get("credito_parcelado_{$p}")?->taxa_percentual ?? 0),
            ]),
        ]);
    }

    // ── Atualizar ─────────────────────────────────────────────────────────────

    public function update(Request $request, OperadoraCartao $operadora)
    {
        $request->validate([
            'nome'               => ['required', 'string', 'max:80'],
            'taxa_debito'        => ['required', 'numeric', 'min:0', 'max:100'],
            'taxa_credito_vista' => ['required', 'numeric', 'min:0', 'max:100'],
            'taxa_credito'       => ['required', 'array', 'min:11'],
            'taxa_credito.*'     => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $operadora) {
            $operadora->update(['nome' => $request->nome]);
            $operadora->taxas()->delete();
            $this->salvarTaxas($operadora, $request);
        });

        return $this->jsonSucesso('Operadora atualizada com sucesso!');
    }

    // ── Excluir ───────────────────────────────────────────────────────────────

    public function destroy(OperadoraCartao $operadora)
    {
        if ($operadora->formasPagamento()->exists()) {
            return $this->jsonErro(
                'Esta operadora está vinculada a formas de pagamento e não pode ser excluída.'
            );
        }

        $operadora->delete();

        return $this->jsonSucesso('Operadora excluída com sucesso!');
    }

    // ── Toggle ativo ──────────────────────────────────────────────────────────

    public function toggleAtivo(OperadoraCartao $operadora)
    {
        $operadora->update(['ativo' => !$operadora->ativo]);

        return $this->jsonSucesso(
            $operadora->ativo ? 'Operadora ativada.' : 'Operadora desativada.',
            ['ativo' => $operadora->ativo]
        );
    }

    // ── Helper: persiste as taxas ─────────────────────────────────────────────

    private function salvarTaxas(OperadoraCartao $operadora, Request $request): void
    {
        $now  = now();
        $rows = [];

        $rows[] = [
            'operadora_id'    => $operadora->id,
            'tipo'            => 'debito',
            'parcelas'        => 1,
            'taxa_percentual' => (float) $request->taxa_debito,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $rows[] = [
            'operadora_id'    => $operadora->id,
            'tipo'            => 'credito_vista',
            'parcelas'        => 1,
            'taxa_percentual' => (float) $request->taxa_credito_vista,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        foreach (range(2, 12) as $p) {
            $rows[] = [
                'operadora_id'    => $operadora->id,
                'tipo'            => 'credito_parcelado',
                'parcelas'        => $p,
                'taxa_percentual' => (float) ($request->taxa_credito[$p] ?? 0),
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        OperadoraCartaoTaxa::insert($rows);
    }
}
