<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use App\Models\LogAtividade;
use App\Models\Usuario;
use App\Models\ConfigSmtp;
use App\Exports\LogUsuariosExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class LogUsuariosController extends Controller
{
    // Máximo de dias que o log é mantido
    const MAX_DIAS = 120;

    // ── Exibição principal ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $empresaId = $this->empresaId();

        $usuarios = Usuario::whereHas('empresas', fn($q) => $q->where('empresa.id', $empresaId))
            ->orderBy('nome_completo')
            ->get(['id', 'nome_completo', 'email']);

        $filtros = $this->normalizarFiltros($request);

        $query = $this->queryBase($empresaId, $filtros);

        // Stats (sem paginação)
        $totalRegistros  = (clone $query)->count();
        $totalUsuarios   = (clone $query)->distinct('usuario_id')->count('usuario_id');
        $totalHoje       = LogAtividade::where('empresa_id', $empresaId)
                            ->whereDate('created_at', today())
                            ->count();
        $logsAntigosDias = LogAtividade::where('empresa_id', $empresaId)
                            ->where('created_at', '<', now()->subDays(self::MAX_DIAS))
                            ->count();

        // Paginação
        $logs = $query->with('usuario:id,nome_completo,email')
                      ->orderByDesc('created_at')
                      ->paginate(50)
                      ->withQueryString();

        return view('configuracoes.logs.index', compact(
            'logs', 'usuarios', 'filtros',
            'totalRegistros', 'totalUsuarios', 'totalHoje', 'logsAntigosDias'
        ));
    }

    // ── Exportar PDF ───────────────────────────────────────────────────────────

    public function exportarPdf(Request $request)
    {
        $empresaId = $this->empresaId();
        $filtros   = $this->normalizarFiltros($request);

        $logs = $this->queryBase($empresaId, $filtros)
                     ->with('usuario:id,nome_completo,email')
                     ->orderByDesc('created_at')
                     ->limit(2000) // segurança: máx 2000 linhas no PDF
                     ->get();

        $empresa = \App\Models\Empresa::find($empresaId);

        $pdf = Pdf::loadView('configuracoes.logs.pdf', compact('logs', 'filtros', 'empresa'))
                  ->setPaper('a4', 'landscape');

        $nomeArquivo = 'log_usuarios_' . now()->format('Y-m-d_H-i') . '.pdf';

        return $pdf->download($nomeArquivo);
    }

    // ── Exportar Excel ─────────────────────────────────────────────────────────

    public function exportarExcel(Request $request)
    {
        $empresaId = $this->empresaId();
        $filtros   = $this->normalizarFiltros($request);

        $nomeArquivo = 'log_usuarios_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return Excel::download(
            new LogUsuariosExport($empresaId, $filtros),
            $nomeArquivo
        );
    }

    // ── Enviar por e-mail ──────────────────────────────────────────────────────

    public function enviarEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email_destinatario' => ['required', 'email', 'max:200'],
        ], [
            'email_destinatario.required' => 'Informe o e-mail do destinatário.',
            'email_destinatario.email'    => 'E-mail inválido.',
        ]);

        if ($validator->fails()) {
            return $this->jsonErro($validator->errors()->first());
        }

        $empresaId = $this->empresaId();
        $filtros   = $this->normalizarFiltros($request);

        // Verifica SMTP da empresa
        $smtpConfig = ConfigSmtp::where('empresa_id', $empresaId)->where('ativo', true)->first();
        if (! $smtpConfig) {
            return $this->jsonErro('SMTP não configurado para esta empresa. Configure em Configurações → SMTP.');
        }

        // Descriptografa a senha
        try {
            $senha = $smtpConfig->senha ? Crypt::decryptString($smtpConfig->senha) : '';
        } catch (\Throwable) {
            $senha = $smtpConfig->senha ?? '';
        }

        // Gera o PDF em memória
        $logs = $this->queryBase($empresaId, $filtros)
                     ->with('usuario:id,nome_completo,email')
                     ->orderByDesc('created_at')
                     ->limit(2000)
                     ->get();

        $empresa = \App\Models\Empresa::find($empresaId);

        $pdf = Pdf::loadView('configuracoes.logs.pdf', compact('logs', 'filtros', 'empresa'))
                  ->setPaper('a4', 'landscape');

        $pdfConteudo = $pdf->output();
        $nomeArquivo = 'log_usuarios_' . now()->format('Y-m-d_H-i') . '.pdf';

        // Configura mailer dinâmico (mesmo padrão do SmtpController)
        $mailerKey = "smtp_log_{$empresaId}";
        config([
            "mail.mailers.{$mailerKey}.transport"  => 'smtp',
            "mail.mailers.{$mailerKey}.host"       => $smtpConfig->host,
            "mail.mailers.{$mailerKey}.port"       => $smtpConfig->porta,
            "mail.mailers.{$mailerKey}.username"   => $smtpConfig->usuario,
            "mail.mailers.{$mailerKey}.password"   => $senha,
            "mail.mailers.{$mailerKey}.encryption" => $smtpConfig->tipo_conexao === 'sem_autenticacao' ? null : $smtpConfig->tipo_conexao,
            "mail.mailers.{$mailerKey}.timeout"    => 20,
            'mail.from.address'                    => $smtpConfig->usuario,
            'mail.from.name'                       => $smtpConfig->nome_remetente ?? config('app.name'),
        ]);

        $destinatario     = $request->email_destinatario;
        $periodoDescricao = $this->descricaoPeriodo($filtros);
        $nomeEmpresa      = $empresa?->nome_fantasia ?? config('app.name');
        $remetente        = auth()->user()->nome_completo;

        try {
            Mail::mailer($mailerKey)->raw(
                "Olá,\n\n" .
                "Segue em anexo o log de atividades dos usuários de {$nomeEmpresa}.\n" .
                "Período: {$periodoDescricao}\n" .
                "Enviado por: {$remetente}\n\n" .
                "Este e-mail foi gerado automaticamente pelo sistema ERParts.",
                function (Message $msg) use ($destinatario, $pdfConteudo, $nomeArquivo, $periodoDescricao, $nomeEmpresa) {
                    $msg->to($destinatario)
                        ->subject("Log de Usuários — {$nomeEmpresa} — {$periodoDescricao}")
                        ->attachData($pdfConteudo, $nomeArquivo, ['mime' => 'application/pdf']);
                }
            );

            return $this->jsonSucesso("Log enviado com sucesso para {$destinatario}!");

        } catch (\Throwable $e) {
            Log::error('LogUsuariosController::enviarEmail', ['error' => $e->getMessage()]);
            return $this->jsonErro('Falha ao enviar e-mail: ' . $e->getMessage());
        }
    }

    // ── Purgar logs antigos (> 120 dias) ──────────────────────────────────────

    public function purgar(Request $request)
    {
        $empresaId = $this->empresaId();
        $limite    = now()->subDays(self::MAX_DIAS);

        $deletados = LogAtividade::where('empresa_id', $empresaId)
                                 ->where('created_at', '<', $limite)
                                 ->delete();

        return $this->jsonSucesso(
            "{$deletados} registro(s) com mais de " . self::MAX_DIAS . " dias foram removidos."
        );
    }

    // ── Helpers privados ───────────────────────────────────────────────────────

    /**
     * Monta a query base com todos os filtros aplicados.
     */
    private function queryBase(int $empresaId, array $filtros)
    {
        $query = LogAtividade::where('empresa_id', $empresaId);

        // Filtro por usuário
        if (! empty($filtros['usuario_id'])) {
            $query->where('usuario_id', $filtros['usuario_id']);
        }

        // Filtro por módulo
        if (! empty($filtros['modulo'])) {
            $query->where('modulo', $filtros['modulo']);
        }

        // Filtro por tipo de ação
        if (! empty($filtros['tipo_acao'])) {
            $query->where('acao', 'like', '%' . $filtros['tipo_acao'] . '%');
        }

        // Filtro por período
        match ($filtros['periodo']) {
            'hoje'   => $query->whereDate('created_at', today()),
            'semana' => $query->whereBetween('created_at', [
                now()->startOfWeek(), now()->endOfWeek(),
            ]),
            'mes'    => $query->whereMonth('created_at', now()->month)
                              ->whereYear('created_at', now()->year),
            'custom' => $this->aplicarPeriodoCustom($query, $filtros),
            default  => null, // 'todos' — sem filtro de data
        };

        return $query;
    }

    private function aplicarPeriodoCustom($query, array $filtros): void
    {
        if (! empty($filtros['data_inicio']) && ! empty($filtros['data_fim'])) {
            $query->whereBetween('created_at', [
                $filtros['data_inicio'] . ' 00:00:00',
                $filtros['data_fim']    . ' 23:59:59',
            ]);
        } elseif (! empty($filtros['data_inicio'])) {
            $query->whereDate('created_at', '>=', $filtros['data_inicio']);
        } elseif (! empty($filtros['data_fim'])) {
            $query->whereDate('created_at', '<=', $filtros['data_fim']);
        }
    }

    /**
     * Normaliza e valida os filtros recebidos via request.
     */
    private function normalizarFiltros(Request $request): array
    {
        $periodo = $request->input('periodo', 'hoje');
        if (! in_array($periodo, ['hoje', 'semana', 'mes', 'custom', 'todos'])) {
            $periodo = 'hoje';
        }

        return [
            'usuario_id'  => $request->input('usuario_id'),
            'modulo'      => $request->input('modulo'),
            'tipo_acao'   => $request->input('tipo_acao'),
            'periodo'     => $periodo,
            'data_inicio' => $request->input('data_inicio'),
            'data_fim'    => $request->input('data_fim'),
        ];
    }

    /**
     * Descrição textual do período selecionado (para o e-mail e PDF).
     */
    private function descricaoPeriodo(array $filtros): string
    {
        return match ($filtros['periodo']) {
            'hoje'   => 'Hoje (' . now()->format('d/m/Y') . ')',
            'semana' => 'Esta semana (' . now()->startOfWeek()->format('d/m') . ' - ' . now()->endOfWeek()->format('d/m/Y') . ')',
            'mes'    => 'Este mês (' . now()->format('m/Y') . ')',
            'custom' => implode(' a ', array_filter([
                ! empty($filtros['data_inicio']) ? Carbon::parse($filtros['data_inicio'])->format('d/m/Y') : null,
                ! empty($filtros['data_fim'])    ? Carbon::parse($filtros['data_fim'])->format('d/m/Y')    : null,
            ])) ?: 'Período personalizado',
            default  => 'Todos os registros',
        };
    }
}
