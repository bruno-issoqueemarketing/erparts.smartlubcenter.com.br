<?php

namespace App\Http\Controllers\Almoxarifado;

use App\Http\Controllers\Controller;
use App\Models\RequisicaoAlmoxarifado;
use App\Models\RequisicaoItem;
use App\Models\Notificacao;
use App\Models\Usuario;
use Illuminate\Http\Request;

class AlmoxarifadoController extends Controller
{
    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $query = RequisicaoAlmoxarifado::with(['os.cliente', 'os.veiculo', 'tecnico', 'itens'])
            ->where('empresa_id', $empresaId)
            ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($busca = $request->busca) {
            $query->where(function ($q) use ($busca) {
                $q->where('numero', 'like', "%{$busca}%")
                  ->orWhereHas('os', fn($o) => $o->where('numero', 'like', "%{$busca}%"))
                  ->orWhereHas('os.cliente', fn($c) =>
                      $c->where('nome_completo', 'like', "%{$busca}%")
                  )
                  ->orWhereHas('tecnico', fn($t) =>
                      $t->where('nome_completo', 'like', "%{$busca}%")
                  );
            });
        }

        $requisicoes = $query->paginate(20)->withQueryString();

        $totais = RequisicaoAlmoxarifado::where('empresa_id', $empresaId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('almoxarifado.index', compact('requisicoes', 'totais'));
    }

    public function marcarEntregue(Request $request, RequisicaoAlmoxarifado $requisicao)
    {
        $this->autorizarEmpresa($requisicao->empresa_id);

        $requisicao->update([
            'status'     => 'entregue',
            'entregue_em'=> now(),
        ]);

        $requisicao->itens()->update(['status_item' => 'entregue']);

        // Notifica o técnico no sino
        $this->notificarTecnico($requisicao, 'entregue');

        return $this->jsonSucesso("Requisição {$requisicao->numero} marcada como entregue!");
    }

    public function devolver(Request $request, RequisicaoAlmoxarifado $requisicao)
    {
        $this->autorizarEmpresa($requisicao->empresa_id);

        $request->validate([
            'motivo' => ['required', 'string', 'max:300'],
        ]);

        $requisicao->update([
            'status'           => 'devolvida',
            'devolvida_em'     => now(),
            'motivo_devolucao' => $request->motivo,
        ]);

        $requisicao->itens()->update(['status_item' => 'devolvido']);

        // Notifica técnico
        $this->notificarTecnico($requisicao, 'devolvida', $request->motivo);

        return $this->jsonSucesso("Requisição {$requisicao->numero} devolvida.");
    }

    public function enviarMensagem(Request $request, RequisicaoAlmoxarifado $requisicao)
    {
        $this->autorizarEmpresa($requisicao->empresa_id);

        $request->validate([
            'mensagem' => ['required', 'string', 'max:500'],
        ]);

        $this->notificarTecnico($requisicao, 'mensagem', $request->mensagem);

        return $this->jsonSucesso('Mensagem enviada para o técnico!');
    }

    public function romaneio(RequisicaoAlmoxarifado $requisicao)
    {
        $this->autorizarEmpresa($requisicao->empresa_id);

        $empresaId = $requisicao->empresa_id;
        $requisicao->load([
            'os.cliente', 'os.veiculo', 'tecnico', 'os.empresa',
            'itens.produto.estoques' => fn($q) => $q->where('empresa_id', $empresaId),
        ]);

        return view('almoxarifado.romaneio', compact('requisicao'));
    }

    public function dados(RequisicaoAlmoxarifado $requisicao)
    {
        $this->autorizarEmpresa($requisicao->empresa_id);
        $requisicao->load(['os.cliente', 'os.veiculo', 'tecnico', 'itens.produto']);

        return $this->jsonSucesso('Requisição carregada.', [
            'id'              => $requisicao->id,
            'numero'          => $requisicao->numero,
            'status'          => $requisicao->status,
            'os_numero'       => $requisicao->os?->numero,
            'cliente'         => $requisicao->os?->cliente?->nome_completo,
            'veiculo'         => $requisicao->os?->veiculo ? "{$requisicao->os->veiculo->marca} {$requisicao->os->veiculo->modelo} - {$requisicao->os->veiculo->placa}" : null,
            'tecnico'         => $requisicao->tecnico?->nome_completo,
            'criado_em'       => $requisicao->created_at->format('d/m/Y H:i'),
            'entregue_em'     => $requisicao->entregue_em?->format('d/m/Y H:i'),
            'devolvida_em'    => $requisicao->devolvida_em?->format('d/m/Y H:i'),
            'motivo_devolucao'=> $requisicao->motivo_devolucao,
            'itens'           => $requisicao->itens->map(fn($i) => [
                'id'          => $i->id,
                'descricao'   => $i->descricao,
                'quantidade'  => $i->quantidade,
                'unidade'     => $i->unidade,
                'status_item' => $i->status_item,
                'produto_id'  => $i->produto_id,
            ]),
        ]);
    }

    private function notificarTecnico(RequisicaoAlmoxarifado $req, string $acao, string $detalhe = ''): void
    {
        try {
            if (!$req->tecnico_id) return;

            $usuario = Usuario::where('status', 'ativo')
                ->whereHas('tecnico', fn($q) => $q->where('id', $req->tecnico_id))
                ->first();

            if (!$usuario) return;

            $titulos = [
                'entregue'  => "Peças entregues — {$req->numero}",
                'devolvida' => "Peças não encontradas — {$req->numero}",
                'mensagem'  => "Almoxarifado: {$req->numero}",
            ];

            $msgs = [
                'entregue'  => "Os itens da requisição {$req->numero} (OS #{$req->os?->numero}) foram entregues.",
                'devolvida' => "Não foi possível separar os itens da {$req->numero}. Motivo: {$detalhe}",
                'mensagem'  => $detalhe,
            ];

            Notificacao::create([
                'empresa_id' => $req->empresa_id,
                'usuario_id' => $usuario->id,
                'tipo'       => 'assinatura_os', // reusa o tipo existente
                'titulo'     => $titulos[$acao] ?? "Almoxarifado — {$req->numero}",
                'mensagem'   => $msgs[$acao] ?? $detalhe,
                'link'       => route('os.show', $req->os_id),
            ]);
        } catch (\Exception $e) {}
    }

    private function autorizarEmpresa(int $empresaId): void
    {
        if ($empresaId !== $this->empresaId()) abort(403);
    }
}
