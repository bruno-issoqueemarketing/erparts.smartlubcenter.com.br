<?php

namespace App\Http\Controllers\Veiculo;

use App\Http\Controllers\Controller;
use App\Models\Veiculo;
use App\Models\Cliente;
use Illuminate\Http\Request;

class VeiculoController extends Controller
{
    public function index(Request $request)
    {
        $query = Veiculo::with('cliente')->orderBy('placa');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('placa',  'like', "%{$busca}%")
                  ->orWhere('marca', 'like', "%{$busca}%")
                  ->orWhere('modelo','like', "%{$busca}%")
                  ->orWhereHas('cliente', fn($c) =>
                      $c->where('nome_completo','like',"%{$busca}%")
                        ->orWhere('razao_social','like',"%{$busca}%")
                  );
            });
        }

        if ($request->filled('marca'))     $query->where('marca',  'like', "%{$request->marca}%");
        if ($request->filled('modelo'))    $query->where('modelo', 'like', "%{$request->modelo}%");
        if ($request->filled('cliente_id'))$query->where('cliente_id', $request->cliente_id);

        $veiculos = $query->paginate(15)->withQueryString();

        return view('veiculos.index', compact('veiculos'));
    }

    public function store(Request $request)
    {
        $request->validate($this->regras());

        $veiculo = Veiculo::create($request->only([
            'cliente_id','placa','renavam','chassi',
            'marca','modelo','versao','cor','ano_fabricacao','ano_modelo',
            'combustivel','km_atual','observacoes',
        ]));

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Veículo cadastrado com sucesso!', [
                'id'   => $veiculo->id,
                'text' => "{$veiculo->placa} — {$veiculo->marca} {$veiculo->modelo}",
                'placa'=> $veiculo->placa,
                'marca'=> $veiculo->marca,
                'modelo'=> $veiculo->modelo,
            ], 201);
        }

        return $this->comSucesso('Veículo cadastrado com sucesso!', 'veiculos.index');
    }

    public function update(Request $request, Veiculo $veiculo)
    {
        $request->validate($this->regras($veiculo->id));

        $veiculo->update($request->only([
            'cliente_id','placa','renavam','chassi',
            'marca','modelo','versao','cor','ano_fabricacao','ano_modelo',
            'combustivel','km_atual','observacoes',
        ]));

        return $this->jsonSucesso('Veículo atualizado com sucesso!');
    }

    public function destroy(Veiculo $veiculo)
    {
        if ($veiculo->ordensServico()->exists()) {
            return $this->jsonErro(
                'Não é possível excluir este veículo, pois ele possui ordens de serviço vinculadas.'
            );
        }

        $veiculo->delete();

        return $this->jsonSucesso('Veículo excluído com sucesso!');
    }

    public function porCliente(Request $request)
    {
        $veiculos = Veiculo::where('cliente_id', $request->cliente_id)
            ->orderBy('modelo')
            ->get()
            ->map(fn($v) => [
                'id'            => $v->id,
                'text'          => "{$v->placa} — {$v->marca} {$v->modelo} ({$v->ano_modelo})",
                'placa'         => $v->placa,
                'marca'         => $v->marca,
                'modelo'        => $v->modelo,
                'ano_fabricacao'=> $v->ano_fabricacao,
                'ano_modelo'    => $v->ano_modelo,
                'cor'           => $v->cor,
                'km_atual'      => $v->km_atual,
            ]);

        return response()->json(['results' => $veiculos]);
    }

    public function historico(Veiculo $veiculo)
    {
        $veiculo->load(['ordensServico' => fn($q) => $q->with('statusOs')->latest()->limit(20)]);

        return $this->jsonSucesso('Histórico carregado.', [
            'veiculo'        => $veiculo->only(['id','placa','marca','modelo','ano_modelo','cor','km_atual']),
            'ordens_servico' => $veiculo->ordensServico->map(fn($os) => [
                'id'         => $os->id,
                'data'       => $os->created_at?->format('d/m/Y'),
                'status'     => $os->statusOs?->nome,
                'km'         => $os->km_entrada,
                'total'      => $os->total,
            ]),
        ]);
    }

    private function regras(?int $ignorarId = null): array
    {
        return [
            'cliente_id'    => ['required', 'exists:cliente,id'],
            'placa'         => ['required', 'string', 'max:10'],
            'marca'         => ['required', 'string', 'max:80'],
            'modelo'        => ['required', 'string', 'max:100'],
            'versao'        => ['nullable', 'string', 'max:100'],
            'cor'           => ['nullable', 'string', 'max:50'],
            'ano_fabricacao'=> ['nullable', 'integer', 'min:1900', 'max:2099'],
            'ano_modelo'    => ['nullable', 'integer', 'min:1900', 'max:2099'],
            'combustivel'   => ['nullable', 'string', 'max:30'],
            'km_atual'      => ['nullable', 'numeric', 'min:0'],
            'renavam'       => ['nullable', 'string', 'max:20'],
            'chassi'        => ['nullable', 'string', 'max:50'],
            'observacoes'   => ['nullable', 'string'],
        ];
    }
}
