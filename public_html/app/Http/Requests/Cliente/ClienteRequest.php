<?php

namespace App\Http\Requests\Cliente;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isPJ = $this->tipo_pessoa === 'juridica';

        return [
            'tipo_pessoa'            => ['required', Rule::in(['fisica', 'juridica'])],
            'status'                 => ['required', Rule::in(['ativo', 'inativo'])],

            // Pessoa Física
            'nome_completo'          => [Rule::requiredIf(! $isPJ), 'nullable', 'string', 'max:150'],
            'cpf'                    => ['nullable', 'string', 'max:14'],
            'rg'                     => ['nullable', 'string', 'max:20'],
            'sexo'                   => ['nullable', Rule::in(['masculino', 'feminino', 'outro'])],
            'data_nascimento'        => ['nullable', 'date'],
            'apelido'                => ['nullable', 'string', 'max:100'],

            // Pessoa Jurídica
            'cnpj'                   => ['nullable', 'string', 'max:18'],
            'razao_social'           => [Rule::requiredIf($isPJ), 'nullable', 'string', 'max:200'],
            'nome_fantasia'          => ['nullable', 'string', 'max:200'],
            'inscricao_estadual'     => ['nullable', 'string', 'max:30'],
            'codigo_municipio'       => ['nullable', 'string', 'max:10'],

            // Comercial
            'tabela_preco_id'        => ['nullable', 'exists:tabela_preco,id'],

            // Fiscal
            'restricao'              => ['nullable', Rule::in(['sem_restricao', 'com_restricao'])],
            'emissao_nota_automatica'=> ['boolean'],
            'iss_retido'             => ['boolean'],
            'consumidor_final'       => ['boolean'],
            'produtor_rural'         => ['boolean'],

            // Contatos (array)
            'contatos'               => ['nullable', 'array'],
            'contatos.*.tipo'        => ['required_with:contatos.*', Rule::in(['telefone_fixo', 'celular', 'whatsapp', 'email', 'email_fiscal'])],
            'contatos.*.valor'       => ['required_with:contatos.*', 'string', 'max:200'],

            // Endereços (array)
            'enderecos'              => ['nullable', 'array'],
            'enderecos.*.cep'        => ['nullable', 'string', 'max:9'],
            'enderecos.*.endereco'   => ['nullable', 'string', 'max:200'],
            'enderecos.*.numero'     => ['nullable', 'string', 'max:20'],
            'enderecos.*.bairro'     => ['nullable', 'string', 'max:100'],
            'enderecos.*.cidade'     => ['nullable', 'string', 'max:100'],
            'enderecos.*.estado'     => ['nullable', 'string', 'size:2'],
            'enderecos.*.complemento'=> ['nullable', 'string', 'max:200'],

            'observacoes'            => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_pessoa.required'      => 'Selecione o tipo de pessoa.',
            'nome_completo.required_if' => 'O nome completo é obrigatório para pessoa física.',
            'razao_social.required_if'  => 'A razão social é obrigatória para pessoa jurídica.',
            'contatos.*.tipo.required_with'  => 'Informe o tipo do contato.',
            'contatos.*.valor.required_with' => 'Informe o valor do contato.',
        ];
    }
}
