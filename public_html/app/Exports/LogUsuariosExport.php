<?php

namespace App\Exports;

use App\Models\LogAtividade;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LogUsuariosExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    public function __construct(
        private int   $empresaId,
        private array $filtros = []
    ) {}

    public function title(): string
    {
        return 'Log de Usuários';
    }

    public function headings(): array
    {
        return [
            'Data',
            'Horário',
            'Usuário',
            'E-mail',
            'Módulo',
            'Ação / Evento',
            'Endereço IP',
            'Navegador / Dispositivo',
        ];
    }

    public function collection(): Collection
    {
        $query = LogAtividade::where('empresa_id', $this->empresaId)
                             ->with('usuario:id,nome_completo,email');

        $this->aplicarFiltros($query);

        return $query->orderByDesc('created_at')
                     ->limit(10000)
                     ->get()
                     ->map(function (LogAtividade $log) {
                         return [
                             $log->created_at->format('d/m/Y'),
                             $log->created_at->format('H:i:s'),
                             $log->usuario?->nome_completo ?? 'Sistema',
                             $log->usuario?->email ?? '—',
                             $this->traduzirModulo($log->modulo),
                             $log->acao,
                             $log->ip ?? '—',
                             $this->resumirUserAgent($log->user_agent),
                         ];
                     });
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = 'H';

        // Cabeçalho
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D4ED8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E40AF']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Linhas de dados — zebra
        for ($row = 2; $row <= $lastRow; $row++) {
            $bg = $row % 2 === 0 ? 'EFF6FF' : 'FFFFFF';
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DBEAFE']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
        }

        $sheet->freezePane('A2');

        return [];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function aplicarFiltros($query): void
    {
        if (! empty($this->filtros['usuario_id'])) {
            $query->where('usuario_id', $this->filtros['usuario_id']);
        }

        if (! empty($this->filtros['modulo'])) {
            $query->where('modulo', $this->filtros['modulo']);
        }

        if (! empty($this->filtros['tipo_acao'])) {
            $query->where('acao', 'like', '%' . $this->filtros['tipo_acao'] . '%');
        }

        match ($this->filtros['periodo'] ?? 'hoje') {
            'hoje'   => $query->whereDate('created_at', today()),
            'semana' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'mes'    => $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
            'custom' => $this->aplicarPeriodoCustom($query),
            default  => null,
        };
    }

    private function aplicarPeriodoCustom($query): void
    {
        if (! empty($this->filtros['data_inicio']) && ! empty($this->filtros['data_fim'])) {
            $query->whereBetween('created_at', [
                $this->filtros['data_inicio'] . ' 00:00:00',
                $this->filtros['data_fim']    . ' 23:59:59',
            ]);
        } elseif (! empty($this->filtros['data_inicio'])) {
            $query->whereDate('created_at', '>=', $this->filtros['data_inicio']);
        } elseif (! empty($this->filtros['data_fim'])) {
            $query->whereDate('created_at', '<=', $this->filtros['data_fim']);
        }
    }

    private function traduzirModulo(?string $modulo): string
    {
        return match ($modulo) {
            'auth'          => 'Autenticação',
            'usuario'       => 'Usuários',
            'produto'       => 'Produtos',
            'cliente'       => 'Clientes',
            'fornecedor'    => 'Fornecedores',
            'os'            => 'Ordem de Serviço',
            'orcamento'     => 'Orçamento',
            'financeiro'    => 'Financeiro',
            'pdv'           => 'PDV / Caixa',
            'compras'       => 'Compras',
            'almoxarifado'  => 'Almoxarifado',
            'agendamento'   => 'Agendamentos',
            'relatorio'     => 'Relatórios',
            'configuracao'  => 'Configurações',
            'empresa'       => 'Empresa',
            'permissao'     => 'Permissões',
            'marketing'     => 'Marketing',
            'garantia'      => 'Garantia',
            default         => $modulo ?? '—',
        };
    }

    private function resumirUserAgent(?string $ua): string
    {
        if (empty($ua)) return '—';

        if (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) {
            if (str_contains($ua, 'Android'))    return 'Android';
            if (str_contains($ua, 'iPhone'))     return 'iPhone / iOS';
            return 'Mobile';
        }

        if (str_contains($ua, 'Chrome'))  return 'Google Chrome';
        if (str_contains($ua, 'Firefox')) return 'Mozilla Firefox';
        if (str_contains($ua, 'Safari'))  return 'Safari';
        if (str_contains($ua, 'Edge'))    return 'Microsoft Edge';
        if (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident')) return 'Internet Explorer';

        return mb_substr($ua, 0, 60);
    }
}
