<?php

namespace App\Http\Controllers\Produto;

use App\Http\Controllers\Controller;
use App\Models\Estoque;
use App\Models\Marca;
use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProdutoImportacaoController extends Controller
{
    // Colunas do template na ordem exata
    private const COLUNAS = [
        'codigo_interno'   => 'Código Interno',
        'codigo_fabricante'=> 'Código Fabricante *',
        'titulo'           => 'Título do Produto *',
        'prateleira'       => 'Prateleira',
        'preco_custo'      => 'Valor de Custo',
        'preco_venda'      => 'Valor de Venda',
        'marca'            => 'Marca',
        'similares'        => 'Similares (separar com |)',
        'aplicacoes'       => 'Aplicações (separar com |)',
        'unidade_medida'   => 'Unidade de Medida',
        'ncm'              => 'NCM',
        'ean'              => 'Código de Barras',
        'cfop'             => 'CFOP',
        'peso_bruto'       => 'Peso Bruto (kg)',
        'peso_liquido'     => 'Peso Líquido (kg)',
        'observacoes'      => 'Observações',
    ];

    public function index()
    {
        return view('produtos.importar');
    }

    // ── Download do modelo Excel ──────────────────────────────────────────────

    public function downloadModelo()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Produtos');

        $campos  = array_keys(self::COLUNAS);
        $labels  = array_values(self::COLUNAS);
        $obrigatorios = ['codigo_fabricante', 'titulo'];
        $colunaLetras = range('A', 'Z');

        // Cabeçalho
        foreach ($labels as $i => $label) {
            $col  = $colunaLetras[$i];
            $cell = $col . '1';
            $sheet->setCellValue($cell, $label);

            $isObrg = in_array($campos[$i], $obrigatorios);
            $sheet->getStyle($cell)->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $isObrg ? 'C1121F' : 'E63946']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CC2F3C']]],
            ]);
            $sheet->getColumnDimension($col)->setWidth(20);
        }

        $sheet->getRowDimension(1)->setRowHeight(40);

        // Linha de exemplo
        $exemplo = [
            'INT-001',
            'FAB-12345',
            'Filtro de Óleo Motor',
            'A-01',
            '25.90',
            '45.90',
            'MANN',
            'FAB-12346|FAB-12347',
            'FIAT/UNO/1.0/2005-2014|VW/GOL/1.6/2010-2020',
            'UN',
            '84219900',
            '7891234567890',
            '5102',
            '0.350',
            '0.320',
            'Filtro compatível com motor 1.0 flexpower',
        ];

        foreach ($exemplo as $i => $val) {
            $cell = $colunaLetras[$i] . '2';
            $sheet->setCellValue($cell, $val);
            $sheet->getStyle($cell)->applyFromArray([
                'font'      => ['italic' => true, 'color' => ['rgb' => '6B7280'], 'size' => 9],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']]],
            ]);
        }

        // Freeze header
        $sheet->freezePane('A2');

        // Aba de instruções
        $inst = $spreadsheet->createSheet();
        $inst->setTitle('Instruções');
        $instrucoes = [
            ['INSTRUÇÕES DE PREENCHIMENTO', true, 'E63946'],
            [''],
            ['* Campos obrigatórios marcados com asterisco (fundo vermelho escuro).'],
            ['* Código Fabricante é utilizado para identificar produtos já cadastrados.'],
            ['* Deixe Código Interno em branco para geração automática.'],
            [''],
            ['SIMILARES', true, 'E63946'],
            ['Separe múltiplos códigos fabricante com | (pipe).'],
            ['Exemplo: FAB-001|FAB-002|FAB-003'],
            [''],
            ['APLICAÇÕES', true, 'E63946'],
            ['Separe múltiplas aplicações com | (pipe).'],
            ['Formato de cada aplicação: MARCA/MODELO/MOTOR/ANO_INICIAL-ANO_FINAL'],
            ['Exemplo: FORD/FIESTA/1.0/2010-2020|VW/GOL/1.6/2015-2022'],
            [''],
            ['VALORES MONETÁRIOS', true, 'E63946'],
            ['Use ponto como separador decimal. Exemplos: 25.90, 1250.00'],
            [''],
            ['PESO', true, 'E63946'],
            ['Informe em quilogramas. Exemplo: 0.350 = 350 gramas'],
        ];

        foreach ($instrucoes as $i => $linha) {
            $text  = $linha[0] ?? '';
            $bold  = $linha[1] ?? false;
            $color = $linha[2] ?? '374151';
            $cell  = 'A' . ($i + 1);
            $inst->setCellValue($cell, $text);
            if ($bold) {
                $inst->getStyle($cell)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => $color]],
                ]);
            }
        }
        $inst->getColumnDimension('A')->setWidth(80);

        $spreadsheet->setActiveSheetIndex(0);

        $writer   = new Xlsx($spreadsheet);
        $filename = 'modelo-importacao-erparts.xlsx';

        return response()->streamDownload(
            fn() => $writer->save('php://output'),
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ── Preview: lê e analisa sem salvar ─────────────────────────────────────

    public function preview(Request $request)
    {
        $request->validate([
            'arquivo' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        $arquivo = $request->file('arquivo');
        $ext     = strtolower($arquivo->getClientOriginalExtension());

        try {
            $rows = $ext === 'csv'
                ? $this->parseCsv($arquivo->getRealPath())
                : $this->parseXlsx($arquivo->getRealPath());
        } catch (\Exception $e) {
            return $this->jsonErro('Erro ao ler o arquivo: ' . $e->getMessage());
        }

        $rows = array_filter($rows, fn($r) => trim($r['titulo'] ?? '') || trim($r['codigo_fabricante'] ?? ''));

        if (empty($rows)) {
            return $this->jsonErro('O arquivo não contém dados válidos. Verifique se seguiu o modelo.');
        }

        $tempPath = $arquivo->store('temp/importacao', 'local');

        $novos      = [];
        $divergentes = [];
        $erros      = [];

        foreach (array_values($rows) as $idx => $row) {
            $linha     = $idx + 2;
            $codFab    = trim($row['codigo_fabricante'] ?? '');
            $titulo    = trim($row['titulo'] ?? '');

            if (!$titulo) {
                $erros[] = "Linha {$linha}: Título é obrigatório.";
                continue;
            }

            $existente = $codFab
                ? Produto::with('marca')->where('codigo_fabricante', $codFab)->first()
                : null;

            if ($existente) {
                $diffs = $this->compararCampos($existente, $row);
                $divergentes[] = [
                    'linha'             => $linha,
                    'id'                => $existente->id,
                    'titulo_atual'      => $existente->titulo,
                    'codigo_fabricante' => $codFab,
                    'diferencas'        => $diffs,
                    'tem_divergencia'   => count($diffs) > 0,
                ];
            } else {
                $novos[] = [
                    'linha'             => $linha,
                    'titulo'            => $titulo,
                    'codigo_fabricante' => $codFab,
                    'marca'             => trim($row['marca'] ?? '') ?: null,
                    'preco_custo'       => $this->normalizarValor($row['preco_custo'] ?? null),
                    'preco_venda'       => $this->normalizarValor($row['preco_venda'] ?? null),
                ];
            }
        }

        return $this->jsonSucesso('Arquivo processado.', [
            'temp_path'   => $tempPath,
            'total'       => count($rows),
            'novos'       => $novos,
            'divergentes' => $divergentes,
            'erros'       => $erros,
        ]);
    }

    // ── Importação efetiva ────────────────────────────────────────────────────

    public function importar(Request $request)
    {
        $request->validate([
            'temp_path'              => ['required', 'string'],
            'confirmar_atualizacao'  => ['nullable', 'boolean'],
        ]);

        $disco   = Storage::disk('local');
        $caminho = $disco->path($request->temp_path);

        if (!$disco->exists($request->temp_path)) {
            return $this->jsonErro('Arquivo temporário não encontrado. Faça o upload novamente.');
        }

        $ext  = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
        $rows = $ext === 'csv'
            ? $this->parseCsv($caminho)
            : $this->parseXlsx($caminho);

        $rows = array_filter($rows, fn($r) => trim($r['titulo'] ?? ''));
        $stats = ['criados' => 0, 'atualizados' => 0, 'ignorados' => 0, 'erros' => []];

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $codFab = trim($row['codigo_fabricante'] ?? '');
                $titulo = trim($row['titulo'] ?? '');
                if (!$titulo) continue;

                $existente = $codFab
                    ? Produto::where('codigo_fabricante', $codFab)->first()
                    : null;

                if ($existente) {
                    if ($request->boolean('confirmar_atualizacao')) {
                        $this->atualizarProduto($existente, $row);
                        $stats['atualizados']++;
                    } else {
                        $stats['ignorados']++;
                    }
                } else {
                    $this->criarProduto($row);
                    $stats['criados']++;
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->jsonErro('Erro durante a importação: ' . $e->getMessage());
        }

        Storage::disk('local')->delete($request->temp_path);

        $partes = ["{$stats['criados']} produto(s) criado(s)"];
        if ($stats['atualizados'] > 0) $partes[] = "{$stats['atualizados']} atualizado(s)";
        if ($stats['ignorados'] > 0)   $partes[] = "{$stats['ignorados']} ignorado(s) (já existia)";

        return $this->jsonSucesso(implode(', ', $partes) . '.', $stats);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function parseXlsx(string $path): array
    {
        $reader      = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $raw         = $sheet->toArray(null, true, true, false);

        return $this->mapRows($raw);
    }

    private function parseCsv(string $path): array
    {
        $rows   = [];
        $campos = array_keys(self::COLUNAS);

        if (($handle = fopen($path, 'r')) !== false) {
            fgetcsv($handle); // skip header
            while (($data = fgetcsv($handle)) !== false) {
                $rows[] = array_combine($campos, array_pad($data, count($campos), null));
            }
            fclose($handle);
        }
        return $rows;
    }

    private function mapRows(array $rawRows): array
    {
        if (count($rawRows) < 2) return [];

        $campos = array_keys(self::COLUNAS);
        $result = [];

        foreach (array_slice($rawRows, 1) as $row) {
            $values = array_values($row);
            if (count(array_filter($values, fn($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }
            $mapped = [];
            foreach ($campos as $i => $campo) {
                $mapped[$campo] = isset($values[$i]) ? (string)($values[$i] ?? '') : '';
            }
            $result[] = $mapped;
        }
        return $result;
    }

    private function compararCampos(Produto $produto, array $row): array
    {
        $diffs  = [];
        $checks = [
            'titulo'         => ['label' => 'Título',        'atual' => $produto->titulo],
            'unidade_medida' => ['label' => 'Und. Medida',   'atual' => $produto->unidade_medida],
            'ncm'            => ['label' => 'NCM',           'atual' => $produto->ncm],
            'ean'            => ['label' => 'Cód. Barras',   'atual' => $produto->ean],
            'cfop'           => ['label' => 'CFOP',          'atual' => $produto->cfop],
            'observacoes'    => ['label' => 'Observações',   'atual' => $produto->observacoes],
        ];

        foreach ($checks as $campo => $info) {
            $novo  = trim($row[$campo] ?? '');
            $atual = (string)($info['atual'] ?? '');
            if ($novo && $novo !== $atual) {
                $diffs[] = ['campo' => $info['label'], 'atual' => $atual ?: '(vazio)', 'novo' => $novo];
            }
        }

        // Valores monetários
        foreach (['preco_custo' => 'Custo', 'preco_venda' => 'Venda'] as $campo => $label) {
            $novo = $this->normalizarValor($row[$campo] ?? null);
            if ($novo > 0 && abs($novo - (float)$produto->$campo) > 0.001) {
                $diffs[] = [
                    'campo' => $label,
                    'atual' => 'R$ ' . number_format((float)$produto->$campo, 2, ',', '.'),
                    'novo'  => 'R$ ' . number_format($novo, 2, ',', '.'),
                ];
            }
        }

        // Peso
        foreach (['peso_bruto' => 'Peso Bruto', 'peso_liquido' => 'Peso Líquido'] as $campo => $label) {
            $novo = $this->normalizarValor($row[$campo] ?? null);
            $atual = (float)($produto->$campo ?? 0);
            if ($novo > 0 && abs($novo - $atual) > 0.001) {
                $diffs[] = ['campo' => $label, 'atual' => $atual ? "{$atual} kg" : '(vazio)', 'novo' => "{$novo} kg"];
            }
        }

        // Marca
        $marcaNova = trim($row['marca'] ?? '');
        if ($marcaNova && $produto->marca?->nome !== $marcaNova) {
            $diffs[] = [
                'campo' => 'Marca',
                'atual' => $produto->marca?->nome ?? '(sem marca)',
                'novo'  => $marcaNova,
            ];
        }

        return $diffs;
    }

    private function criarProduto(array $row): void
    {
        $produto = Produto::create([
            'titulo'            => trim($row['titulo']),
            'codigo_interno'    => trim($row['codigo_interno'] ?? '') ?: null,
            'codigo_fabricante' => trim($row['codigo_fabricante'] ?? '') ?: null,
            'marca_id'          => $this->resolverMarca($row['marca'] ?? null),
            'preco_custo'       => $this->normalizarValor($row['preco_custo'] ?? null),
            'preco_venda'       => $this->normalizarValor($row['preco_venda'] ?? null),
            'unidade_medida'    => trim($row['unidade_medida'] ?? '') ?: null,
            'ncm'               => trim($row['ncm'] ?? '') ?: null,
            'ean'               => trim($row['ean'] ?? '') ?: null,
            'cfop'              => trim($row['cfop'] ?? '') ?: null,
            'peso_bruto'        => $this->normalizarValor($row['peso_bruto'] ?? null) ?: null,
            'peso_liquido'      => $this->normalizarValor($row['peso_liquido'] ?? null) ?: null,
            'observacoes'       => trim($row['observacoes'] ?? '') ?: null,
            'status'            => 'ativo',
        ]);

        $this->sincronizarSimilares($produto, $row['similares'] ?? null);
        $this->sincronizarAplicacoes($produto, $row['aplicacoes'] ?? null);
        $this->criarEstoqueInicial($produto, trim($row['prateleira'] ?? '') ?: null);
    }

    private function atualizarProduto(Produto $produto, array $row): void
    {
        $updates = [];

        if (trim($row['titulo'] ?? '')) $updates['titulo'] = trim($row['titulo']);
        if ($mid = $this->resolverMarca($row['marca'] ?? null)) $updates['marca_id'] = $mid;

        $monetarios = ['preco_custo', 'preco_venda', 'peso_bruto', 'peso_liquido'];
        foreach ($monetarios as $campo) {
            $v = $this->normalizarValor($row[$campo] ?? null);
            if ($v > 0) $updates[$campo] = $v;
        }

        $strings = ['unidade_medida', 'ncm', 'ean', 'cfop', 'observacoes', 'codigo_interno'];
        foreach ($strings as $campo) {
            $v = trim($row[$campo] ?? '');
            if ($v) $updates[$campo] = $v;
        }

        if ($updates) $produto->update($updates);

        // Prateleira
        $prateleira = trim($row['prateleira'] ?? '');
        if ($prateleira) {
            $empresaId = auth()->user()->empresas->first()?->id;
            if ($empresaId) {
                Estoque::where('produto_id', $produto->id)
                    ->where('empresa_id', $empresaId)
                    ->update(['prateleira' => $prateleira]);
            }
        }

        $this->sincronizarSimilares($produto, $row['similares'] ?? null);
        $this->sincronizarAplicacoes($produto, $row['aplicacoes'] ?? null);
    }

    private function criarEstoqueInicial(Produto $produto, ?string $prateleira): void
    {
        $empresaId = auth()->user()->empresas->first()?->id;
        if (!$empresaId) return;

        Estoque::firstOrCreate(
            ['produto_id' => $produto->id, 'empresa_id' => $empresaId],
            ['quantidade' => 0, 'prateleira' => $prateleira]
        );
    }

    private function resolverMarca(?string $nome): ?int
    {
        $nome = trim($nome ?? '');
        if (!$nome) return null;
        return Marca::firstOrCreate(['nome' => $nome])->id;
    }

    private function sincronizarSimilares(Produto $produto, ?string $similares): void
    {
        $similares = trim($similares ?? '');
        if (!$similares) return;

        $codigos = array_filter(array_map('trim', explode('|', $similares)));
        $produto->similares()->delete();
        foreach ($codigos as $codigo) {
            $produto->similares()->create(['codigo_fabricante' => $codigo]);
        }
    }

    private function sincronizarAplicacoes(Produto $produto, ?string $aplicacoes): void
    {
        $aplicacoes = trim($aplicacoes ?? '');
        if (!$aplicacoes) return;

        $items = array_filter(array_map('trim', explode('|', $aplicacoes)));
        $produto->aplicacoes()->delete();
        foreach ($items as $item) {
            $partes = explode('/', $item);
            if (count($partes) < 2) continue;
            $anos = isset($partes[3]) ? explode('-', $partes[3]) : [null, null];
            $produto->aplicacoes()->create([
                'marca'       => $partes[0] ?? null,
                'modelo'      => $partes[1] ?? null,
                'motor'       => $partes[2] ?? null,
                'ano_inicial' => $anos[0] ?? null,
                'ano_final'   => $anos[1] ?? null,
            ]);
        }
    }

    private function normalizarValor(mixed $valor): float
    {
        if ($valor === null || $valor === '' || $valor === false) return 0;
        if (is_numeric($valor)) return (float)$valor;

        $str = trim((string)$valor);
        // Formato brasileiro: 1.234,56
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d{1,2})?$/', $str)) {
            $str = str_replace(['.', ','], ['', '.'], $str);
        } else {
            // Remove qualquer separador de milhar e normaliza decimal
            $str = str_replace(',', '.', $str);
            // Se tiver mais de um ponto, mantém só o último
            if (substr_count($str, '.') > 1) {
                $str = str_replace('.', '', substr($str, 0, strrpos($str, '.')))
                     . '.' . substr($str, strrpos($str, '.') + 1);
            }
        }
        return (float)$str;
    }
}
