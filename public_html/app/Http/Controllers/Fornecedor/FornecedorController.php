<?php

namespace App\Http\Controllers\Fornecedor;

use App\Http\Controllers\Controller;
use App\Models\Fornecedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FornecedorController extends Controller
{
    public function index(Request $request)
    {
        $query = Fornecedor::orderBy('razao_social');

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('razao_social',  'like', "%{$busca}%")
                  ->orWhere('nome_completo','like', "%{$busca}%")
                  ->orWhere('nome_fantasia','like', "%{$busca}%")
                  ->orWhere('cnpj',        'like', "%{$busca}%")
                  ->orWhere('cpf',         'like', "%{$busca}%")
                  ->orWhere('telefone',    'like', "%{$busca}%")
                  ->orWhere('whatsapp',    'like', "%{$busca}%")
                  ->orWhere('email',       'like', "%{$busca}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $fornecedores = $query->paginate(15)->withQueryString();

        return view('fornecedores.index', compact('fornecedores'));
    }

    public function store(Request $request)
    {
        $request->validate($this->regras($request));

        $fornecedor = Fornecedor::create($this->prepararDados($request));

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Fornecedor cadastrado com sucesso!', [
                'id'   => $fornecedor->id,
                'text' => $fornecedor->razao_social ?? $fornecedor->nome_completo,
            ], 201);
        }

        return $this->comSucesso('Fornecedor cadastrado com sucesso!', 'fornecedores.index');
    }

    public function show(Fornecedor $fornecedor)
    {
        if (request()->expectsJson()) {
            return $this->jsonSucesso('Fornecedor carregado.', [
                'id'                 => $fornecedor->id,
                'tipo_pessoa'        => $fornecedor->tipo_pessoa,
                'status'             => $fornecedor->status,
                'nome_completo'      => $fornecedor->nome_completo,
                'razao_social'       => $fornecedor->razao_social,
                'nome_fantasia'      => $fornecedor->nome_fantasia,
                'apelido'            => $fornecedor->apelido,
                'cpf'                => $fornecedor->cpf,
                'rg'                 => $fornecedor->rg,
                'cnpj'               => $fornecedor->cnpj,
                'inscricao_estadual' => $fornecedor->inscricao_estadual,
                'sexo'               => $fornecedor->sexo,
                'telefone'           => $fornecedor->telefone,
                'celular'            => $fornecedor->celular,
                'whatsapp'           => $fornecedor->whatsapp,
                'email'              => $fornecedor->email,
                'email_fiscal'       => $fornecedor->email_fiscal,
                'cep'                => $fornecedor->cep,
                'endereco'           => $fornecedor->endereco,
                'numero'             => $fornecedor->numero,
                'bairro'             => $fornecedor->bairro,
                'cidade'             => $fornecedor->cidade,
                'estado'             => $fornecedor->estado,
                'complemento'        => $fornecedor->complemento,
                'ponto_referencia'   => $fornecedor->ponto_referencia,
                'codigo_municipio'   => $fornecedor->codigo_municipio,
                'observacoes'        => $fornecedor->observacoes,
            ]);
        }

        return view('fornecedores.show', compact('fornecedor'));
    }

    public function update(Request $request, Fornecedor $fornecedor)
    {
        $request->validate($this->regras($request, $fornecedor->id));

        $fornecedor->update($this->prepararDados($request));

        if ($request->expectsJson()) {
            return $this->jsonSucesso('Fornecedor atualizado com sucesso!');
        }

        return $this->comSucesso('Fornecedor atualizado com sucesso!');
    }

    public function destroy(Fornecedor $fornecedor)
    {
        if ($fornecedor->compras()->exists()) {
            return $this->jsonErro(
                'Não é possível excluir este fornecedor, pois ele possui vínculos financeiros.'
            );
        }

        $fornecedor->delete();

        return $this->jsonSucesso('Fornecedor excluído com sucesso!');
    }

    public function buscar(Request $request)
    {
        $termo      = $request->q ?? '';
        $termoDigitos = preg_replace('/\D/', '', $termo); // só números (para busca por CNPJ/CPF)

        $fornecedores = Fornecedor::where('status', 'ativo')
            ->where(function ($q) use ($termo, $termoDigitos) {
                $q->where('razao_social',  'like', "%{$termo}%")
                  ->orWhere('nome_completo','like', "%{$termo}%")
                  ->orWhere('nome_fantasia','like', "%{$termo}%")
                  ->orWhere('cnpj',        'like', "%{$termo}%")
                  ->orWhere('cpf',         'like', "%{$termo}%");

                // Busca por dígitos apenas (XML envia CNPJ sem formatação)
                if (strlen($termoDigitos) >= 8) {
                    $q->orWhereRaw("REPLACE(REPLACE(REPLACE(cnpj,'.',''),'/',''),'-','') LIKE ?",
                        ["%{$termoDigitos}%"]);
                }
            })
            ->limit(20)
            ->get()
            ->map(fn($f) => [
                'id'    => $f->id,
                'text'  => $f->razao_social ?? $f->nome_completo,
                'cnpj'  => $f->cnpj ?? $f->cpf,
                'cidade'=> $f->cidade,
                'estado'=> $f->estado,
            ]);

        return response()->json(['results' => $fornecedores]);
    }

    public function negociacoes(Fornecedor $fornecedor)
    {
        $compras = $fornecedor->compras()
            ->latest()
            ->paginate(10);

        return $this->jsonSucesso('Negociações carregadas.', ['compras' => $compras]);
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

            if ($res->successful() && !isset($res->json()['erro'])) {
                $d = $res->json();
                return $this->jsonSucesso('CEP consultado.', [
                    'endereco'        => $d['logradouro'] ?? '',
                    'bairro'          => $d['bairro']     ?? '',
                    'cidade'          => $d['localidade'] ?? '',
                    'estado'          => $d['uf']         ?? '',
                    'codigo_municipio'=> $d['ibge']       ?? '',
                ]);
            }
        } catch (\Exception $e) {}

        return $this->jsonErro('CEP não encontrado.');
    }

    private function regras(Request $request, ?int $ignorarId = null): array
    {
        $pj = $request->tipo_pessoa === 'juridica';

        return [
            'tipo_pessoa'   => ['required', 'in:fisica,juridica'],
            'status'        => ['required', 'in:ativo,inativo'],
            'razao_social'  => [$pj ? 'required' : 'nullable', 'string', 'max:200'],
            'nome_completo' => [!$pj ? 'required' : 'nullable', 'string', 'max:200'],
            'cnpj'          => ['nullable', 'string', 'max:20'],
            'cpf'           => ['nullable', 'string', 'max:20'],
            'email'         => ['nullable', 'email', 'max:200'],
            'telefone'      => ['nullable', 'string', 'max:20'],
            'whatsapp'      => ['nullable', 'string', 'max:20'],
            'cep'           => ['nullable', 'string', 'max:10'],
            'observacoes'   => ['nullable', 'string'],
        ];
    }

    private function prepararDados(Request $request): array
    {
        return $request->only([
            'tipo_pessoa', 'status', 'nome_completo', 'razao_social', 'nome_fantasia',
            'apelido', 'cpf', 'rg', 'cnpj', 'inscricao_estadual', 'codigo_municipio',
            'sexo', 'telefone', 'celular', 'whatsapp', 'email', 'email_fiscal',
            'cep', 'endereco', 'numero', 'bairro', 'cidade', 'estado',
            'complemento', 'ponto_referencia', 'observacoes',
        ]);
    }
}
