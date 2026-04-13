<?php

namespace App\Http\Requests\Produto;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdutoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('produto')?->id;

        return [
            'status'               => ['required', Rule::in(['ativo', 'inativo'])],
            'titulo'               => ['required', 'string', 'max:250'],
            'codigo_interno'       => ['nullable', 'string', 'max:50', Rule::unique('produto', 'codigo_interno')->ignore($id)],
            'codigo_fabricante'    => ['nullable', 'string', 'max:100'],
            'marca_id'             => ['nullable', 'exists:marca,id'],
            'tabela_preco_id'      => ['nullable', 'exists:tabela_preco,id'],
            'embalagem_id'         => ['nullable', 'exists:embalagem,id'],

            // Preços — margem pode ser > 100 (ex: produto com 200% de markup)
            'preco_custo'          => ['nullable', 'numeric', 'min:0'],
            'preco_venda'          => ['nullable', 'numeric', 'min:0'],
            'margem_lucro'         => ['nullable', 'numeric'],          // sem max
            'cashback_percentual'  => ['nullable', 'numeric', 'min:0', 'max:100'],
            'frete'                => ['nullable', 'numeric', 'min:0'],
            'acrescimos'           => ['nullable', 'numeric', 'min:0'],

            // Estoque
            'estoque_minimo'       => ['nullable', 'numeric', 'min:0'],
            'estoque_ideal'        => ['nullable', 'numeric', 'min:0'],
            'qtd_minima_venda'     => ['nullable', 'numeric', 'min:0'],
            'garantia_dias'        => ['nullable', 'integer', 'min:0'],
            'curva_abc'            => ['nullable', Rule::in(['A', 'B', 'C'])],
            'prateleira'           => ['nullable', 'string', 'max:50'],

            // Fiscal
            'unidade_medida'       => ['nullable', 'string', 'max:10'],
            'ncm'                  => ['nullable', 'string', 'max:10'],
            'ean'                  => ['nullable', 'string', 'max:14'],
            'cest'                 => ['nullable', 'string', 'max:10'],
            'origem_mercadoria'    => ['nullable', 'integer', 'min:0', 'max:8'],
            'situacao_tributaria'  => ['nullable', 'string', 'max:10'],
            'cfop'                 => ['nullable', 'string', 'max:5'],
            'ipi'                  => ['nullable', 'numeric', 'min:0'],
            'pis'                  => ['nullable', 'numeric', 'min:0'],
            'cofins'               => ['nullable', 'numeric', 'min:0'],
            'cst_pis'              => ['nullable', 'string', 'max:10'],
            'cst_cofins'           => ['nullable', 'string', 'max:10'],
            'info_adicionais_nfe'  => ['nullable', 'string'],
            'possui_combustivel'   => ['nullable', 'boolean'],

            // Marketplace
            'titulo_marketplace'   => ['nullable', 'string', 'max:250'],
            'preco_marketplace'    => ['nullable', 'numeric', 'min:0'],

            // Logística
            'peso_bruto'           => ['nullable', 'numeric', 'min:0'],
            'peso_liquido'         => ['nullable', 'numeric', 'min:0'],

            // Categorias
            'categorias'           => ['nullable', 'array'],
            'categorias.*'         => ['exists:categoria,id'],
            'subcategorias'        => ['nullable', 'array'],
            'subcategorias.*'      => ['exists:subcategoria,id'],

            // Similares — codigo_fabricante só obrigatório se o campo não estiver vazio
            'similares'            => ['nullable', 'array'],
            'similares.*.codigo_fabricante' => ['nullable', 'string', 'max:100'],
            'similares.*.marca_id'          => ['nullable', 'exists:marca,id'],

            // Aplicações
            'aplicacoes'           => ['nullable', 'array'],
            'aplicacoes.*.marca'       => ['nullable', 'string', 'max:80'],
            'aplicacoes.*.modelo'      => ['nullable', 'string', 'max:80'],
            'aplicacoes.*.motor'       => ['nullable', 'string', 'max:80'],
            'aplicacoes.*.ano_inicial' => ['nullable', 'integer', 'min:1900', 'max:2099'],
            'aplicacoes.*.ano_final'   => ['nullable', 'integer', 'min:1900', 'max:2099'],

            // Imagens
            'imagens'              => ['nullable', 'array', 'max:5'],
            'imagens.*'            => ['image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],

            'observacoes'          => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required'       => 'O título do produto é obrigatório.',
            'codigo_interno.unique' => 'Este código interno já está em uso por outro produto.',
            'imagens.*.max'         => 'Cada imagem deve ter no máximo 1MB.',
            'imagens.*.mimes'       => 'Formatos aceitos: jpg, jpeg, png, webp.',
        ];
    }
}
