<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Services\WhatsAppService;
use App\Services\EmailService;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    public function __construct(
        private WhatsAppService $whatsapp,
        private EmailService    $email
    ) {}

    // -------------------------------------------------------------------------
    // Aniversariantes
    // -------------------------------------------------------------------------

    public function aniversariantes(Request $request)
    {
        $periodo = $request->get('periodo', 'hoje');

        $clientes = Cliente::aniversariantes($periodo)
            ->ativos()
            ->with('contatos')
            ->orderByRaw('DAY(data_nascimento)')
            ->get();

        return view('marketing.aniversariantes', compact('clientes', 'periodo'));
    }

    public function enviarAniversario(Request $request, Cliente $cliente)
    {
        $request->validate(['canal' => ['required', 'in:whatsapp,email,ambos']]);

        $empresa    = auth()->user()->empresaAtiva;
        $mensagem   = "🎂 Feliz Aniversário, {$cliente->nome_exibicao}!\n\n";
        $mensagem  .= "A equipe da *{$empresa->nome_fantasia}* deseja um dia repleto de alegrias e realizações!\n\n";
        $mensagem  .= "_Obrigado por confiar em nós!_ 🎉";

        if (in_array($request->canal, ['whatsapp', 'ambos'])) {
            $this->whatsapp->enviar($empresa->id, $cliente->whatsapp_principal, $mensagem);
        }

        if (in_array($request->canal, ['email', 'ambos'])) {
            $this->email->enviarAniversario($cliente, $empresa);
        }

        return $this->jsonSucesso('Mensagem de aniversário enviada com sucesso!');
    }

    public function enviarAniversarioTodos(Request $request)
    {
        $request->validate([
            'periodo' => ['required', 'in:hoje,semana,mes'],
            'canal'   => ['required', 'in:whatsapp,email,ambos'],
        ]);

        $clientes = Cliente::aniversariantes($request->periodo)->ativos()->with('contatos')->get();
        $enviados = 0;

        foreach ($clientes as $cliente) {
            try {
                $this->enviarAniversario($request, $cliente);
                $enviados++;
            } catch (\Exception) {
                // Continua mesmo se um falhar
            }
        }

        return $this->jsonSucesso("Mensagens enviadas para {$enviados} cliente(s)!");
    }

    // -------------------------------------------------------------------------
    // Dia das Mulheres (e outras campanhas por sexo)
    // -------------------------------------------------------------------------

    public function campanhaMulheres()
    {
        $clientes = Cliente::where('sexo', 'feminino')
            ->ativos()
            ->with('contatos')
            ->orderBy('nome_completo')
            ->get();

        return view('marketing.campanha-mulheres', compact('clientes'));
    }

    public function enviarCampanha(Request $request)
    {
        $request->validate([
            'cliente_ids' => ['required', 'array', 'min:1'],
            'cliente_ids.*' => ['exists:cliente,id'],
            'mensagem'    => ['required', 'string', 'max:1000'],
            'canal'       => ['required', 'in:whatsapp,email,ambos'],
        ]);

        $empresa  = auth()->user()->empresaAtiva;
        $clientes = Cliente::whereIn('id', $request->cliente_ids)->with('contatos')->get();
        $enviados = 0;

        foreach ($clientes as $cliente) {
            $msg = str_replace(
                ['{nome}', '{empresa}'],
                [$cliente->nome_exibicao, $empresa->nome_fantasia],
                $request->mensagem
            );

            try {
                if (in_array($request->canal, ['whatsapp', 'ambos']) && $cliente->whatsapp_principal) {
                    $this->whatsapp->enviar($empresa->id, $cliente->whatsapp_principal, $msg);
                }
                if (in_array($request->canal, ['email', 'ambos']) && $cliente->email_principal) {
                    $this->email->enviarCampanha($cliente, $empresa, $msg);
                }
                $enviados++;
            } catch (\Exception) {
                // Continua
            }
        }

        return $this->jsonSucesso("Campanha enviada para {$enviados} cliente(s) com sucesso!");
    }
}
