<?php

namespace App\Exports;

use App\Models\Produto;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProdutosExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    public function __construct(private array $filtros = []) {}

    public function headings(): array
    {
        return [
            'Cód. Interno',
            'Cód. Fabricante',
            'Título',
            'Status',
            'Prateleira',
            'Custo (R$)',
            'Venda (R$)',
            'Margem (%)',
            'Marca',
            'Similares',
            'Aplicações',
            'Und. Medida',
            'NCM',
            'Cód. Barras',
            'CFOP',
            'Peso Bruto (kg)',
            'Peso Líq. (kg)',
            'Observações',
            'Fotos',
        ];
    }

    public function collection(): Collection
    {
        $query = Produto::with([
            'marca',
            'similares',
            'aplicacoes',
            'imagens',
            'estoques',
        ])->orderBy('titulo');

        $this->aplicarFiltros($query);

        return $query->get()->map(function (Produto $p) {
            $estoque    = $p->estoques->first();
            $similares  = $p->similares->pluck('codigo_fabricante')->join(' | ');
            $aplicacoes = $p->aplicacoes->map(fn($a) =>
                implode('/', array_filter([
                    $a->marca, $a->modelo, $a->motor,
                    ($a->ano_inicial && $a->ano_final ? "{$a->ano_inicial}-{$a->ano_final}" : ($a->ano_inicial ?? null)),
                ]))
            )->join(' | ');

            $fotos = $p->imagens->map(fn($img) => url($img->url ?? $img->caminho ?? ''))->join(', ');

            return [
                $p->codigo_interno   ?? '',
                $p->codigo_fabricante ?? '',
                $p->titulo,
                $p->status === 'ativo' ? 'Ativo' : 'Inativo',
                $estoque?->prateleira ?? '',
                number_format((float)$p->preco_custo, 2, ',', '.'),
                number_format((float)$p->preco_venda, 2, ',', '.'),
                number_format((float)$p->margem_lucro, 2, ',', '.'),
                $p->marca?->nome ?? '',
                $similares,
                $aplicacoes,
                $p->unidade_medida ?? '',
                $p->ncm ?? '',
                $p->ean ?? '',
                $p->cfop ?? '',
                $p->peso_bruto ? number_format((float)$p->peso_bruto, 3, ',', '.') : '',
                $p->peso_liquido ? number_format((float)$p->peso_liquido, 3, ',', '.') : '',
                $p->observacoes ?? '',
                $fotos,
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = 'S';

        // Header
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E63946']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CC2F3C']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(35);

        // Linhas de dados — zebra
        for ($row = 2; $row <= $lastRow; $row++) {
            $bg = $row % 2 === 0 ? 'F9FAFB' : 'FFFFFF';
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
            ]);
        }

        // Freeze header
        $sheet->freezePane('A2');

        return [];
    }

    private function aplicarFiltros($query): void
    {
        if (!empty($this->filtros['marca_id'])) {
            $query->where('marca_id', $this->filtros['marca_id']);
        }
        if (!empty($this->filtros['status'])) {
            $query->where('status', $this->filtros['status']);
        }
        if (!empty($this->filtros['sem_estoque'])) {
            $query->whereDoesntHave('estoques', fn($q) => $q->where('quantidade', '>', 0));
        }
        if (!empty($this->filtros['similaridade'])) {
            $query->whereHas('similares', fn($q) =>
                $q->where('codigo_fabricante', 'like', '%' . $this->filtros['similaridade'] . '%')
            );
        }
        if (!empty($this->filtros['busca'])) {
            $busca = $this->filtros['busca'];
            $query->where(fn($q) => $q
                ->where('titulo', 'like', "%{$busca}%")
                ->orWhere('codigo_interno', 'like', "%{$busca}%")
                ->orWhere('codigo_fabricante', 'like', "%{$busca}%")
            );
        }
    }
}
