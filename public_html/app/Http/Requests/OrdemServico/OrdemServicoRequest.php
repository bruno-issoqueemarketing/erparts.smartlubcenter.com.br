<?php

namespace App\Http\Requests\OrdemServico;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrdemServicoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cliente_id'         => ['required', 'exists:cliente,id'],
            'veiculo_id'         => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'         => ['nullable', 'exists:tecnico,id'],
            'status_os_id'       => ['required', 'exists:status_os,id'],
            'km'                 => ['nullable', 'integer', 'min:0'],
            'previsao_entrega'   => ['nullable', 'date'],
            'frete'              => ['nullable', 'numeric', 'min:0'],
            'guincho'            => ['nullable', 'numeric', 'min:0'],
            'desconto_percentual'=> ['nullable', 'numeric', 'min:0', 'max:100'],
            'juros'              => ['nullable', 'numeric', 'min:0'],
            'detalhes'           => ['nullable', 'string'],
            'observacoes'        => ['nullable', 'string'],

            // Produtos
            'produtos'                   => ['nullable', 'array'],
            'produtos.*.produto_id'      => ['required_with:produtos.*', 'exists:produto,id'],
            'produtos.*.tecnico_id'      => ['nullable', 'exists:tecnico,id'],
            'produtos.*.quantidade'      => ['required_with:produtos.*', 'numeric', 'min:0.001'],
            'produtos.*.preco_unitario'  => ['required_with:produtos.*', 'numeric', 'min:0'],
            'produtos.*.desconto'        => ['nullable', 'numeric', 'min:0'],

            // Serviços
            'servicos'                   => ['nullable', 'array'],
            'servicos.*.servico_id'      => ['required_with:servicos.*', 'exists:servico,id'],
            'servicos.*.tecnico_id'      => ['nullable', 'exists:tecnico,id'],
            'servicos.*.quantidade'      => ['nullable', 'numeric', 'min:0.001'],
            'servicos.*.preco_unitario'  => ['required_with:servicos.*', 'numeric', 'min:0'],
            'servicos.*.desconto'        => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.required'                   => 'Selecione um cliente.',
            'status_os_id.required'                 => 'Selecione o status da OS.',
            'produtos.*.produto_id.required_with'   => 'Selecione o produto.',
            'produtos.*.quantidade.required_with'   => 'Informe a quantidade do produto.',
            'produtos.*.preco_unitario.required_with'=> 'Informe o preço unitário do produto.',
        ];
    }
}
