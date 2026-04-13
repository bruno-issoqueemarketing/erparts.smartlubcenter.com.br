<?php

namespace App\Http\Controllers\Servico;

use App\Http\Controllers\Controller;
use App\Models\Servico;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServicoController extends Controller
{
    public function index(Request $request)
    {
        $query = Servico::orderBy('titulo');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('titulo',          'like', "%{$busca}%")
                  ->orWhere('codigo_servico', 'like', "%{$busca}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $servicos = $query->paginate(15)->withQueryString();

        return view('servicos.index', compact('servicos'));
    }

    public function store(Request $request)
    {
        $request->validate($this->regras());

        $dados = $this->prepararDados($request);
        $servico = Servico::create($dados);

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Serviço cadastrado com sucesso!', [
                'id'   => $servico->id,
                'text' => $servico->titulo,
                'preco_venda' => $servico->preco_venda,
            ], 201);
        }

        return $this->comSucesso('Serviço cadastrado com sucesso!', 'servicos.index');
    }

    public function show(Servico $servico)
    {
        if (request()->expectsJson()) {
            return $this->jsonSucesso('Serviço carregado.', [
                'id'                  => $servico->id,
                'status'              => $servico->status,
                'titulo'              => $servico->titulo,
                'codigo_servico'      => $servico->codigo_servico,
                'garantia_dias'       => $servico->garantia_dias,
                'servico_terceiros'   => $servico->servico_terceiros,
                'permite_comissao'    => $servico->permite_comissao,
                'percentual_comissao' => $servico->percentual_comissao,
                'preco_custo'         => $servico->preco_custo,
                'preco_venda'         => $servico->preco_venda,
                'margem_lucro'        => $servico->margem_lucro,
                'cashback_percentual' => $servico->cashback_percentual,
                'frete'               => $servico->frete,
                'acrescimos'          => $servico->acrescimos,
                'observacoes'         => $servico->observacoes,
            ]);
        }

        return view('servicos.show', compact('servico'));
    }

    public function update(Request $request, Servico $servico)
    {
        $request->validate($this->regras());

        $servico->update($this->prepararDados($request));

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Serviço atualizado com sucesso!');
        }

        return $this->comSucesso('Serviço atualizado com sucesso!');
    }

    public function destroy(Servico $servico)
    {
        if ($servico->ordensServico()->exists() || $servico->pdvs()->exists()) {
            return $this->jsonErro(
                'Não é possível excluir este serviço, pois ele possui vínculos financeiros.'
            );
        }

        $servico->delete();

        return $this->jsonSucesso('Serviço excluído com sucesso!');
    }

    public function duplicar(Servico $servico)
    {
        $novo         = $servico->replicate();
        $novo->titulo = $servico->titulo . ' (Cópia)';
        $novo->codigo_servico = 'SVC-' . strtoupper(Str::random(6));
        $novo->save();

        return $this->jsonSucesso('Serviço duplicado com sucesso!', ['id' => $novo->id]);
    }

    public function buscar(Request $request)
    {
        $servicos = Servico::where('status', 'ativo')
            ->where(function ($q) use ($request) {
                $termo = $request->q ?? '';
                $q->where('titulo',           'like', "%{$termo}%")
                  ->orWhere('codigo_servico',  'like', "%{$termo}%");
            })
            ->orderBy('titulo')
            ->limit(20)
            ->get()
            ->map(fn($s) => [
                'id'          => $s->id,
                'text'        => $s->titulo,
                'codigo'      => $s->codigo_servico,
                'preco_venda' => $s->preco_venda,
                'garantia'    => $s->garantia_dias,
            ]);

        return response()->json(['results' => $servicos]);
    }

    private function regras(): array
    {
        return [
            'status'              => ['required', 'in:ativo,inativo'],
            'titulo'              => ['required', 'string', 'max:200'],
            'codigo_servico'      => ['nullable', 'string', 'max:50'],
            'garantia_dias'       => ['nullable', 'integer', 'min:0'],
            'servico_terceiros'   => ['nullable', 'boolean'],
            'permite_comissao'    => ['nullable', 'boolean'],
            'percentual_comissao' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'preco_custo'         => ['nullable', 'numeric', 'min:0'],
            'preco_venda'         => ['nullable', 'numeric', 'min:0'],
            'margem_lucro'        => ['nullable', 'numeric'],
            'cashback_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'frete'               => ['nullable', 'numeric', 'min:0'],
            'acrescimos'          => ['nullable', 'numeric', 'min:0'],
            'observacoes'         => ['nullable', 'string'],
        ];
    }

    private function prepararDados(Request $request): array
    {
        $dados = $request->only([
            'status', 'titulo', 'codigo_servico', 'garantia_dias',
            'servico_terceiros', 'permite_comissao', 'percentual_comissao',
            'preco_custo', 'preco_venda', 'margem_lucro', 'cashback_percentual',
            'frete', 'acrescimos', 'observacoes',
        ]);

        // Converte vírgula para ponto
        foreach (['preco_custo', 'preco_venda', 'frete', 'acrescimos'] as $campo) {
            if (isset($dados[$campo])) {
                $dados[$campo] = str_replace(',', '.', $dados[$campo]);
            }
        }

        // Defaults para campos NOT NULL
        $dados['preco_custo']   = (float) ($dados['preco_custo']   ?? 0);
        $dados['preco_venda']   = (float) ($dados['preco_venda']   ?? 0);
        $dados['frete']         = (float) ($dados['frete']         ?? 0);
        $dados['acrescimos']    = (float) ($dados['acrescimos']    ?? 0);
        $dados['garantia_dias'] = (int)   ($dados['garantia_dias'] ?? 0);
        $dados['servico_terceiros'] = isset($dados['servico_terceiros']) ? 1 : 0;
        $dados['permite_comissao']  = isset($dados['permite_comissao'])  ? 1 : 0;

        // Calcula margem automaticamente
        $custo = $dados['preco_custo'];
        $venda = $dados['preco_venda'];
        if ($custo > 0 && $venda > 0 && empty($dados['margem_lucro'])) {
            $dados['margem_lucro'] = round((($venda - $custo) / $custo) * 100, 2);
        } else {
            $dados['margem_lucro'] = (float) ($dados['margem_lucro'] ?? 0);
        }

        return $dados;
    }
}
