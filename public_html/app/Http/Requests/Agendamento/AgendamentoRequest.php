<?php

namespace App\Http\Requests\Agendamento;

use Illuminate\Foundation\Http\FormRequest;

class AgendamentoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cliente_id'    => ['required', 'exists:cliente,id'],
            'veiculo_id'    => ['nullable', 'exists:veiculo,id'],
            'tecnico_id'    => ['nullable', 'exists:tecnico,id'],
            'data_agendada' => ['required', 'date', 'after_or_equal:today'],
            'horario'       => ['required', 'date_format:H:i'],
            'detalhes'      => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.required'        => 'Selecione o cliente.',
            'data_agendada.required'     => 'Informe a data do agendamento.',
            'data_agendada.after_or_equal' => 'A data deve ser hoje ou no futuro.',
            'horario.required'           => 'Informe o horário.',
            'horario.date_format'        => 'Horário inválido. Use o formato HH:MM.',
        ];
    }
}
