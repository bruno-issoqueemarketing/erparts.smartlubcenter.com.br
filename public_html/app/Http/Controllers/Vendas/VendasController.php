<?php

namespace App\Http\Controllers\Vendas;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Models\Pdv;
use App\Models\PdvPagamento;
use App\Models\PdvProduto;
use App\Models\PdvItemAvulso;
use App\Models\OrdemServico;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class VendasController extends Controller
{
    private int $perPage = 20;

    // =========================================================================
    // LISTAGEM PRINCIPAL
    // =========================================================================

    public function index(Request $request)
    {
        $empresaId = $this->empresaId();
        $page      = max(1, (int) $request->input('page', 1));

        [$unionSql, $bindings] = $this->buildUnionSql($request, $empresaId);

        // Total de registros
        $total = DB::selectOne(
            "SELECT COUNT(*) as total FROM ({$unionSql}) as vendas_union",
            $bindings
        )->total ?? 0;

        // Registros paginados
        $offset  = ($page - 1) * $this->perPage;
        $registros = DB::select(
            "SELECT * FROM ({$unionSql}) as vendas_union ORDER BY data_hora DESC LIMIT {$this->perPage} OFFSET {$offset}",
            $bindings
        );

        $vendas = new LengthAwarePaginator(
            collect($registros),
            $total,
            $this->perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Totalizadores
        $totalValor = DB::selectOne(
            "SELECT SUM(valor_total) as soma FROM ({$unionSql}) as vendas_union",
            $bindings
        )->soma ?? 0;

        $empresas = Empresa::where('status', 'ativo')->orderBy('nome_fantasia')->get();
        $usuarios = Usuario::where('status', 'ativo')->orderBy('nome_completo')->get();

        return view('vendas.index', compact('vendas', 'empresas', 'usuarios', 'totalValor'));
    }

    // =========================================================================
    // DETALHES DE UMA VENDA (AJAX)
    // =========================================================================

    public function detalhes(Request $request)
    {
        $tipo = $request->tipo; // 'pdv' ou 'os'
        $id   = (int) $request->id;

        if ($tipo === 'pdv') {
            $venda = Pdv::with(['cliente', 'empresa', 'usuario', 'produtos.produto', 'avulsos', 'pagamentos'])
                ->findOrFail($id);

            $itens = $venda->produtos->map(fn($p) => [
                'descricao'      => $p->produto?->titulo ?? '—',
                'quantidade'     => $p->quantidade,
                'preco_unitario' => $p->preco_unitario,
                'subtotal'       => $p->subtotal,
            ])->concat($venda->avulsos->map(fn($a) => [
                'descricao'      => $a->descricao,
                'quantidade'     => $a->quantidade,
                'preco_unitario' => $a->preco_unitario,
                'subtotal'       => $a->subtotal,
            ]));

            $pagamentos = $venda->pagamentos->map(fn($p) => [
                'tipo'    => ucfirst($p->tipo),
                'valor'   => $p->valor,
                'parcelas'=> $p->parcelas,
            ]);

            return $this->jsonSucesso('OK', [
                'tipo'        => 'PDV',
                'numero'      => $venda->numero,
                'data_hora'   => $venda->created_at?->format('d/m/Y H:i'),
                'cliente'     => $venda->cliente?->nome_completo ?? $venda->cliente?->razao_social ?? 'Sem cliente',
                'empresa'     => $venda->empresa?->nome_fantasia ?? '—',
                'vendedor'    => $venda->usuario?->nome_completo ?? '—',
                'valor_total' => $venda->valor_total,
                'desconto'    => $venda->desconto,
                'itens'       => $itens,
                'pagamentos'  => $pagamentos,
                'romaneio_url'=> $venda->token_romaneio ? route('pdv.romaneio', $venda->token_romaneio) : null,
                'nfe'         => null,
            ]);
        }

        if ($tipo === 'os') {
            $os = OrdemServico::with([
                'cliente', 'empresa', 'tecnico', 'statusOs',
                'produtos.produto', 'servicos.servico', 'avulsos', 'financeiros',
            ])->findOrFail($id);

            $itens = $os->produtos->map(fn($p) => [
                'descricao'      => $p->produto?->titulo ?? '—',
                'quantidade'     => $p->quantidade,
                'preco_unitario' => $p->preco_unitario,
                'subtotal'       => $p->subtotal,
            ])->concat($os->servicos->map(fn($s) => [
                'descricao'      => $s->servico?->titulo ?? '—',
                'quantidade'     => $s->quantidade,
                'preco_unitario' => $s->preco_unitario,
                'subtotal'       => $s->subtotal,
            ]))->concat($os->avulsos->map(fn($a) => [
                'descricao'      => $a->descricao,
                'quantidade'     => $a->quantidade,
                'preco_unitario' => $a->preco_unitario,
                'subtotal'       => $a->subtotal,
            ]));

            $pagamentos = $os->financeiros->map(fn($f) => [
                'tipo'    => $f->descricao ?? '—',
                'valor'   => $f->valor,
                'parcelas'=> $f->total_parcelas ?? 1,
            ]);

            return $this->jsonSucesso('OK', [
                'tipo'        => 'OS',
                'numero'      => $os->numero,
                'data_hora'   => $os->created_at?->format('d/m/Y H:i'),
                'cliente'     => $os->cliente?->nome_completo ?? $os->cliente?->razao_social ?? 'Sem cliente',
                'empresa'     => $os->empresa?->nome_fantasia ?? '—',
                'vendedor'    => $os->tecnico?->nome_completo ?? '—',
                'valor_total' => $os->valor_total,
                'desconto'    => $os->desconto_percentual ? "{$os->desconto_percentual}%" : null,
                'itens'       => $itens,
                'pagamentos'  => $pagamentos,
                'os_url'      => route('os.show', $os->id),
                'nfe'         => null,
            ]);
        }

        return $this->jsonErro('Tipo de venda inválido.');
    }

    // =========================================================================
    // EXPORTAR EXCEL (CSV)
    // =========================================================================

    public function exportarExcel(Request $request)
    {
        $empresaId = $this->empresaId();
        [$unionSql, $bindings] = $this->buildUnionSql($request, $empresaId);

        $registros = DB::select(
            "SELECT * FROM ({$unionSql}) as vendas_union ORDER BY data_hora DESC",
            $bindings
        );

        $filename = 'vendas_' . now()->format('Y-m-d_H-i') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($registros) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 para Excel
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Data/Hora', 'Tipo', 'Número', 'Cliente', 'Empresa',
                'Vendedor/Técnico', 'Valor Total', 'NFe/NFSe',
            ], ';');
            foreach ($registros as $row) {
                fputcsv($handle, [
                    \Carbon\Carbon::parse($row->data_hora)->format('d/m/Y H:i'),
                    strtoupper($row->tipo),
                    $row->numero,
                    $row->cliente_nome,
                    $row->empresa_nome,
                    $row->vendedor_nome,
                    number_format($row->valor_total, 2, ',', '.'),
                    $row->nfe ?? '',
                ], ';');
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // =========================================================================
    // EXPORTAR PDF (impressão HTML)
    // =========================================================================

    public function exportarPdf(Request $request)
    {
        $empresaId = $this->empresaId();
        [$unionSql, $bindings] = $this->buildUnionSql($request, $empresaId);

        $registros = DB::select(
            "SELECT * FROM ({$unionSql}) as vendas_union ORDER BY data_hora DESC",
            $bindings
        );

        $totalValor = collect($registros)->sum('valor_total');
        $empresa    = Empresa::find($empresaId);
        $filtros    = $this->descricaoFiltros($request);

        return view('vendas.pdf', compact('registros', 'totalValor', 'empresa', 'filtros'));
    }

    // =========================================================================
    // ENVIAR E-MAIL
    // =========================================================================

    public function enviarEmail(Request $request)
    {
        $request->validate([
            'tipo' => ['required', 'in:pdv,os'],
            'id'   => ['required', 'integer'],
        ]);

        try {
            if ($request->tipo === 'pdv') {
                $pdv = Pdv::with(['cliente.contatos', 'empresa', 'produtos.produto', 'pagamentos'])->findOrFail($request->id);
                if (!$pdv->cliente?->email_principal) {
                    return $this->jsonErro('Cliente não possui e-mail cadastrado.');
                }
                $service = app(\App\Services\EmailService::class);
                $service->enviarComprovantePdv($pdv);
                return $this->jsonSucesso('E-mail enviado com sucesso!');
            }

            if ($request->tipo === 'os') {
                $os = OrdemServico::with(['cliente.contatos', 'empresa', 'produtos.produto', 'servicos.servico', 'avulsos'])->findOrFail($request->id);
                if (!$os->cliente?->email_principal) {
                    return $this->jsonErro('Cliente não possui e-mail cadastrado.');
                }
                $service = app(\App\Services\EmailService::class);
                $service->enviarComprovanteOs($os);
                return $this->jsonSucesso('E-mail enviado com sucesso!');
            }
        } catch (\Exception $e) {
            return $this->jsonErro('Erro ao enviar e-mail: ' . $e->getMessage());
        }

        return $this->jsonErro('Tipo inválido.');
    }

    // =========================================================================
    // ENVIAR WHATSAPP
    // =========================================================================

    public function enviarWhatsapp(Request $request)
    {
        $request->validate([
            'tipo' => ['required', 'in:pdv,os'],
            'id'   => ['required', 'integer'],
        ]);

        try {
            if ($request->tipo === 'pdv') {
                $pdv = Pdv::with(['cliente.contatos', 'empresa', 'produtos.produto', 'avulsos', 'pagamentos'])->findOrFail($request->id);
                if (!$pdv->cliente?->whatsapp_principal) {
                    return $this->jsonErro('Cliente não possui WhatsApp cadastrado.');
                }

                $pdf      = Pdf::loadView('vendas.comprovante-pdv', compact('pdv'))->setPaper('a4');
                $tmpPath  = storage_path('app/temp/comprovante_pdv_' . $pdv->id . '_' . time() . '.pdf');
                $this->garantirDiretorioTemp();
                $pdf->save($tmpPath);

                $legenda = "🧾 *Comprovante PDV #{$pdv->numero}*\n"
                         . "*{$pdv->empresa?->nome_fantasia}*\n"
                         . "💰 Total: R$ " . number_format((float) $pdv->valor_total, 2, ',', '.');

                \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviarMidia(
                    $pdv->empresa_id,
                    $pdv->cliente->whatsapp_principal,
                    $tmpPath,
                    'comprovante_pdv_' . $pdv->numero . '.pdf',
                    $legenda
                );

                @unlink($tmpPath);
                return $this->jsonSucesso('Comprovante enviado via WhatsApp!');
            }

            if ($request->tipo === 'os') {
                $os = OrdemServico::with(['cliente.contatos', 'empresa', 'produtos.produto', 'servicos.servico', 'avulsos', 'veiculo', 'tecnico', 'statusOs'])->findOrFail($request->id);
                if (!$os->cliente?->whatsapp_principal) {
                    return $this->jsonErro('Cliente não possui WhatsApp cadastrado.');
                }

                $pdf      = Pdf::loadView('vendas.comprovante-os', compact('os'))->setPaper('a4');
                $tmpPath  = storage_path('app/temp/comprovante_os_' . $os->id . '_' . time() . '.pdf');
                $this->garantirDiretorioTemp();
                $pdf->save($tmpPath);

                $legenda = "🔧 *Comprovante OS #{$os->numero}*\n"
                         . "*{$os->empresa?->nome_fantasia}*\n"
                         . "💰 Total: R$ " . number_format((float) $os->valor_total, 2, ',', '.');

                \App\Http\Controllers\Configuracoes\WhatsAppConfigController::enviarMidia(
                    $os->empresa_id,
                    $os->cliente->whatsapp_principal,
                    $tmpPath,
                    'comprovante_os_' . $os->numero . '.pdf',
                    $legenda
                );

                @unlink($tmpPath);
                return $this->jsonSucesso('Comprovante enviado via WhatsApp!');
            }
        } catch (\Exception $e) {
            return $this->jsonErro('Erro ao enviar WhatsApp: ' . $e->getMessage());
        }

        return $this->jsonErro('Tipo inválido.');
    }

    private function garantirDiretorioTemp(): void
    {
        $dir = storage_path('app/temp');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // =========================================================================
    // HELPERS INTERNOS
    // =========================================================================

    /**
     * Monta o SQL da UNION entre PDV e OS com os filtros aplicados.
     * Retorna [sql_string, bindings_array].
     */
    private function buildUnionSql(Request $request, int $empresaId): array
    {
        // ── PDV ───────────────────────────────────────────────────────────────
        $pdvQ = DB::table('pdv as p')
            ->leftJoin('cliente as c',  'p.cliente_id',  '=', 'c.id')
            ->leftJoin('empresa as e',  'p.empresa_id',  '=', 'e.id')
            ->leftJoin('usuario as u',  'p.usuario_id',  '=', 'u.id')
            ->select([
                DB::raw("'pdv' as tipo"),
                'p.id',
                'p.numero',
                DB::raw("COALESCE(c.nome_completo, c.razao_social, 'Sem cliente') as cliente_nome"),
                'e.nome_fantasia as empresa_nome',
                DB::raw("COALESCE(u.nome_completo, '—') as vendedor_nome"),
                'p.valor_total',
                DB::raw("NULL as nfe"),
                'p.created_at as data_hora',
                'p.usuario_id',
            ])
            ->where('p.empresa_id', $empresaId)
            ->where('p.status', 'finalizado');

        // ── OS ────────────────────────────────────────────────────────────────
        $osQ = DB::table('ordem_servico as os')
            ->leftJoin('cliente as c',  'os.cliente_id',  '=', 'c.id')
            ->leftJoin('empresa as e',  'os.empresa_id',  '=', 'e.id')
            ->leftJoin('tecnico as t',  'os.tecnico_id',  '=', 't.id')
            ->select([
                DB::raw("'os' as tipo"),
                'os.id',
                'os.numero',
                DB::raw("COALESCE(c.nome_completo, c.razao_social, 'Sem cliente') as cliente_nome"),
                'e.nome_fantasia as empresa_nome',
                DB::raw("COALESCE(t.nome_completo, '—') as vendedor_nome"),
                'os.valor_total',
                DB::raw("NULL as nfe"),
                'os.created_at as data_hora',
                DB::raw("NULL as usuario_id"),
            ])
            ->where('os.empresa_id', $empresaId)
            ->whereNotNull('os.enviada_ao_caixa_em');

        // ── Filtros comuns ────────────────────────────────────────────────────
        $periodo = $request->input('periodo');

        if ($periodo === 'hoje') {
            $pdvQ->whereDate('p.created_at', today());
            $osQ->whereDate('os.created_at', today());
        } elseif ($periodo === 'ontem') {
            $pdvQ->whereDate('p.created_at', today()->subDay());
            $osQ->whereDate('os.created_at', today()->subDay());
        } elseif ($periodo === 'semana') {
            $pdvQ->whereBetween('p.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
            $osQ->whereBetween('os.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($periodo === 'mes') {
            $pdvQ->whereMonth('p.created_at', now()->month)->whereYear('p.created_at', now()->year);
            $osQ->whereMonth('os.created_at', now()->month)->whereYear('os.created_at', now()->year);
        } elseif ($periodo === 'periodo' && $request->filled('data_inicio') && $request->filled('data_fim')) {
            $inicio = $request->data_inicio . ' 00:00:00';
            $fim    = $request->data_fim    . ' 23:59:59';
            $pdvQ->whereBetween('p.created_at', [$inicio, $fim]);
            $osQ->whereBetween('os.created_at', [$inicio, $fim]);
        }

        if ($request->filled('empresa_filtro')) {
            $pdvQ->where('p.empresa_id', $request->empresa_filtro);
            $osQ->where('os.empresa_id', $request->empresa_filtro);
        }

        if ($request->filled('usuario_filtro')) {
            $pdvQ->where('p.usuario_id', $request->usuario_filtro);
            // Para OS, o usuario_filtro não se aplica (é tecnico_id, diferente de usuario)
            $osQ->whereRaw('1 = 0'); // exclui OS quando filtro por usuário específico
        }

        // Filtro de busca livre (número ou cliente)
        if ($request->filled('busca')) {
            $b = '%' . $request->busca . '%';
            $pdvQ->where(function ($q) use ($b) {
                $q->where('p.numero', 'like', $b)
                  ->orWhere('c.nome_completo', 'like', $b)
                  ->orWhere('c.razao_social', 'like', $b);
            });
            $osQ->where(function ($q) use ($b) {
                $q->where('os.numero', 'like', $b)
                  ->orWhere('c.nome_completo', 'like', $b)
                  ->orWhere('c.razao_social', 'like', $b);
            });
        }

        // ── Monta SQL e bindings ──────────────────────────────────────────────
        $pdvSql      = $pdvQ->toSql();
        $osSql       = $osQ->toSql();
        $pdvBindings = $pdvQ->getBindings();
        $osBindings  = $osQ->getBindings();

        $unionSql = "({$pdvSql}) UNION ALL ({$osSql})";
        $bindings = array_merge($pdvBindings, $osBindings);

        return [$unionSql, $bindings];
    }

    /**
     * Texto descritivo dos filtros ativos para o cabeçalho do PDF.
     */
    private function descricaoFiltros(Request $request): string
    {
        $partes = [];
        $periodo = $request->input('periodo');

        if ($periodo === 'hoje')    $partes[] = 'Hoje';
        elseif ($periodo === 'ontem')   $partes[] = 'Ontem';
        elseif ($periodo === 'semana')  $partes[] = 'Esta semana';
        elseif ($periodo === 'mes')     $partes[] = 'Este mês';
        elseif ($periodo === 'periodo' && $request->filled('data_inicio')) {
            $partes[] = 'Período: ' . \Carbon\Carbon::parse($request->data_inicio)->format('d/m/Y')
                      . ' a ' . \Carbon\Carbon::parse($request->data_fim)->format('d/m/Y');
        }

        if ($request->filled('busca')) $partes[] = 'Busca: ' . $request->busca;

        return $partes ? implode(' | ', $partes) : 'Todos os registros';
    }
}
