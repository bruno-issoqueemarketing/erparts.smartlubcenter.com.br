<?php

namespace App\Http\Controllers;

use App\Models\Notificacao;
use App\Models\OrdemServico;
use App\Models\Pdv;
use App\Models\Financeiro;
use Illuminate\Http\Request;

// =============================================================================
// Notificações (painel do sino)
// =============================================================================

class NotificacaoController extends Controller
{
    /** Lista notificações não lidas do usuário atual */
    public function index()
    {
        $naoLidas = auth()->user()
            ->notificacoesNaoLidas()
            ->latest()
            ->limit(20)
            ->get();

        $lidas = auth()->user()
            ->notificacoes()
            ->lidas()
            ->latest()
            ->limit(10)
            ->get();

        $total = $naoLidas->count();

        return response()->json([
            'nao_lidas' => $naoLidas,
            'lidas'     => $lidas,
            'total'     => $total,
        ]);
    }

    /** Marca uma notificação como lida */
    public function marcarLida(Notificacao $notificacao)
    {
        abort_if($notificacao->usuario_id !== auth()->id(), 403);
        $notificacao->marcarComoLida();
        return $this->jsonSucesso('Notificação marcada como lida.');
    }

    /** Marca todas as notificações como lidas */
    public function marcarTodasLidas()
    {
        auth()->user()
            ->notificacoesNaoLidas()
            ->update(['lida' => true, 'lida_em' => now()]);

        return $this->jsonSucesso('Todas as notificações foram marcadas como lidas.');
    }

    /** Endpoint de polling para o badge do sino (retorna apenas a contagem) */
    public function contagem()
    {
        $total = auth()->user()->notificacoesNaoLidas()->count();
        return response()->json(['total' => $total]);
    }
}


// =============================================================================
// Frente de Caixa (Caixa ERP)
// =============================================================================

class CaixaErpController extends Controller
{
    /**
     * Lista vendas finalizadas (OS + PDV) com pagamento em aberto.
     * O usuário pode dar baixa, emitir nota, imprimir recibo.
     */
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        // OS com financeiro em aberto
        $os = OrdemServico::with(['cliente', 'veiculo', 'statusOs', 'financeiros'])
            ->whereHas('financeiros', fn($q) => $q->where('status', 'aberto'))
            ->when($request->busca, fn($q) =>
                $q->where('numero', 'like', "%{$request->busca}%")
                  ->orWhereHas('cliente', fn($c) => $c->where('nome_completo', 'like', "%{$request->busca}%"))
            )
            ->latest()
            ->get()
            ->map(fn($o) => array_merge($o->toArray(), ['tipo_doc' => 'OS']));

        // PDV com financeiro em aberto
        $pdvs = Pdv::with(['cliente', 'financeiros'])
            ->whereHas('financeiros', fn($q) => $q->where('status', 'aberto'))
            ->latest()
            ->get()
            ->map(fn($p) => array_merge($p->toArray(), ['tipo_doc' => 'PDV']));

        $movimentos = collect($os)->merge($pdvs)->sortByDesc('created_at')->values();

        return view('caixa.index', compact('movimentos'));
    }

    /** Dá baixa em todos os títulos em aberto de uma OS ou PDV */
    public function darBaixaCompleta(Request $request)
    {
        $request->validate([
            'origem'         => ['required', 'in:os,pdv'],
            'origem_id'      => ['required', 'integer'],
            'data_pagamento' => ['required', 'date'],
            'forma_pagamento_id' => ['required', 'exists:forma_pagamento,id'],
        ]);

        $titulos = Financeiro::where('origem', $request->origem)
            ->where('origem_id', $request->origem_id)
            ->where('status', 'aberto')
            ->get();

        foreach ($titulos as $titulo) {
            $titulo->darBaixa($request->data_pagamento, $request->forma_pagamento_id);
        }

        return $this->jsonSucesso("Baixa realizada em {$titulos->count()} título(s).");
    }
}
