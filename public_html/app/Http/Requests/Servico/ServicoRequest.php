<?php

namespace App\Http\Requests\Servico;

use Illuminate\Foundation\Http\FormRequest;

class ServicoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'status'              => ['required', 'in:ativo,inativo'],
            'titulo'              => ['required', 'string', 'max:200'],
            'codigo_servico'      => ['nullable', 'string', 'max:50'],
            'servico_terceiro'    => ['boolean'],
            'garantia_dias'       => ['nullable', 'integer', 'min:0'],
            'permite_comissao'    => ['boolean'],
            'comissao_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'preco_custo'         => ['nullable', 'numeric', 'min:0'],
            'preco_venda'         => ['required', 'numeric', 'min:0'],
            'margem_lucro'        => ['nullable', 'numeric'],
            'cashback_percentual' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'observacoes'         => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'      => 'O título do serviço é obrigatório.',
            'preco_venda.required' => 'O preço de venda é obrigatório.',
        ];
    }
}


// -----------------------------------------------------------------------------

namespace App\Http\Requests\Veiculo;

use Illuminate\Foundation\Http\FormRequest;

class VeiculoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cliente_id'  => ['required', 'exists:cliente,id'],
            'placa'       => ['nullable', 'string', 'max:10'],
            'marca'       => ['nullable', 'string', 'max:80'],
            'modelo'      => ['nullable', 'string', 'max:80'],
            'ano'         => ['nullable', 'integer', 'min:1900', 'max:2099'],
            'cor'         => ['nullable', 'string', 'max:50'],
            'combustivel' => ['nullable', 'string', 'max:50'],
            'km'          => ['nullable', 'integer', 'min:0'],
            'chassi'      => ['nullable', 'string', 'max:30'],
            'renavam'     => ['nullable', 'string', 'max:15'],
            'observacoes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Selecione o proprietário do veículo.',
        ];
    }
}


// -----------------------------------------------------------------------------

namespace App\Http\Requests\Tecnico;

use Illuminate\Foundation\Http\FormRequest;

class TecnicoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'usuario_id'    => ['nullable', 'exists:usuario,id'],
            'nome_completo' => ['required', 'string', 'max:150'],
            'cpf'           => ['nullable', 'string', 'max:14'],
            'whatsapp'      => ['nullable', 'string', 'max:20'],
            'status'        => ['required', 'in:ativo,inativo'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome_completo.required' => 'O nome completo é obrigatório.',
            'status.required'        => 'Informe o status do técnico.',
        ];
    }
}


// -----------------------------------------------------------------------------

namespace App\Http\Requests\Fornecedor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FornecedorRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isPJ = $this->tipo_pessoa === 'juridica';

        return [
            'tipo_pessoa'        => ['required', Rule::in(['fisica', 'juridica'])],
            'status'             => ['required', Rule::in(['ativo', 'inativo'])],
            'nome_completo'      => [Rule::requiredIf(! $isPJ), 'nullable', 'string', 'max:150'],
            'cpf'                => ['nullable', 'string', 'max:14'],
            'rg'                 => ['nullable', 'string', 'max:20'],
            'sexo'               => ['nullable', Rule::in(['masculino', 'feminino', 'outro'])],
            'cnpj'               => ['nullable', 'string', 'max:18'],
            'razao_social'       => [Rule::requiredIf($isPJ), 'nullable', 'string', 'max:200'],
            'nome_fantasia'      => ['nullable', 'string', 'max:200'],
            'inscricao_estadual' => ['nullable', 'string', 'max:30'],
            'observacoes'        => ['nullable', 'string'],

            // Contatos
            'contatos'           => ['nullable', 'array'],
            'contatos.*.tipo'    => ['required_with:contatos.*', Rule::in(['telefone_fixo', 'celular', 'whatsapp', 'email', 'email_fiscal'])],
            'contatos.*.valor'   => ['required_with:contatos.*', 'string', 'max:200'],

            // Endereço
            'enderecos'          => ['nullable', 'array'],
            'enderecos.*.cep'    => ['nullable', 'string', 'max:9'],
            'enderecos.*.endereco' => ['nullable', 'string', 'max:200'],
            'enderecos.*.numero'   => ['nullable', 'string', 'max:20'],
            'enderecos.*.bairro'   => ['nullable', 'string', 'max:100'],
            'enderecos.*.cidade'   => ['nullable', 'string', 'max:100'],
            'enderecos.*.estado'   => ['nullable', 'string', 'size:2'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_pessoa.required'      => 'Selecione o tipo de pessoa.',
            'nome_completo.required_if' => 'O nome completo é obrigatório para pessoa física.',
            'razao_social.required_if'  => 'A razão social é obrigatória para pessoa jurídica.',
        ];
    }
}
