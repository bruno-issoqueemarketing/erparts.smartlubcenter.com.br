<?php

namespace App\Http\Controllers\Configuracoes;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class BackupController extends Controller
{
    // Diretório onde os backups ficam dentro do disco 'local'
    const BACKUP_DIR  = 'backups';
    const MAX_BACKUPS = 10; // mantém apenas os 10 últimos

    public function index()
    {
        $backups = $this->listarBackups();
        $tamanhoTotal = collect($backups)->sum('tamanho_bytes');

        return view('configuracoes.backups.index', compact('backups', 'tamanhoTotal'));
    }

    public function gerar(Request $request)
    {
        set_time_limit(300); // 5 minutos para backups grandes
        ini_set('memory_limit', '512M');

        try {
            $nomeArquivo = 'erparts_backup_' . now()->format('Y-m-d_H-i-s') . '.sql.zip';
            $caminhoTemp = storage_path('app/' . self::BACKUP_DIR . '/temp_' . Str::random(8) . '.sql');

            // Garante que o diretório existe
            Storage::disk('local')->makeDirectory(self::BACKUP_DIR);

            // Gera o dump SQL
            $this->gerarDumpSql($caminhoTemp);

            // Comprime em ZIP
            $caminhoZip = storage_path('app/' . self::BACKUP_DIR . '/' . $nomeArquivo);
            $this->comprimirParaZip($caminhoTemp, $caminhoZip, str_replace('.zip', '', $nomeArquivo));

            // Remove o SQL temporário
            if (file_exists($caminhoTemp)) {
                unlink($caminhoTemp);
            }

            // Verifica se o ZIP foi criado
            if (!file_exists($caminhoZip)) {
                return $this->jsonErro('Erro ao gerar o arquivo de backup.');
            }

            $tamanho = filesize($caminhoZip);

            // Limpa backups antigos (mantém apenas os 10 últimos)
            $this->limparBackupsAntigos();

            return $this->jsonSucesso('Backup gerado com sucesso!', [
                'arquivo'       => $nomeArquivo,
                'tamanho'       => $this->formatarTamanho($tamanho),
                'tamanho_bytes' => $tamanho,
                'data'          => now()->format('d/m/Y H:i:s'),
                'url_download'  => route('config.backups.download', ['arquivo' => $nomeArquivo]),
            ]);

        } catch (\Exception $e) {
            \Log::error('Erro ao gerar backup: ' . $e->getMessage());
            return $this->jsonErro('Erro ao gerar backup: ' . $e->getMessage());
        }
    }

    public function download(Request $request, string $arquivo)
    {
        // Sanitiza o nome do arquivo para evitar path traversal
        $arquivo  = basename($arquivo);
        $caminho  = storage_path('app/' . self::BACKUP_DIR . '/' . $arquivo);

        if (!file_exists($caminho) || !str_ends_with($arquivo, '.zip')) {
            abort(404, 'Arquivo de backup não encontrado.');
        }

        return response()->download($caminho, $arquivo, [
            'Content-Type'        => 'application/zip',
            'Content-Disposition' => "attachment; filename=\"{$arquivo}\"",
        ]);
    }

    public function deletar(Request $request)
    {
        $request->validate(['arquivo' => ['required', 'string']]);

        $arquivo = basename($request->arquivo); // sanitiza
        $caminho = storage_path('app/' . self::BACKUP_DIR . '/' . $arquivo);

        if (!file_exists($caminho) || !str_ends_with($arquivo, '.zip')) {
            return $this->jsonErro('Arquivo não encontrado.');
        }

        unlink($caminho);

        return $this->jsonSucesso('Backup excluído com sucesso!');
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function listarBackups(): array
    {
        $dir     = storage_path('app/' . self::BACKUP_DIR);
        $backups = [];

        if (!is_dir($dir)) return $backups;

        $arquivos = glob($dir . '/erparts_backup_*.sql.zip');

        if (!$arquivos) return $backups;

        // Ordena do mais recente para o mais antigo
        usort($arquivos, fn($a, $b) => filemtime($b) - filemtime($a));

        foreach ($arquivos as $caminho) {
            $nome    = basename($caminho);
            $tamanho = filesize($caminho);
            $data    = filemtime($caminho);

            // Extrai data do nome: erparts_backup_2025-01-15_14-30-00.sql.zip
            preg_match('/erparts_backup_(\d{4}-\d{2}-\d{2})_(\d{2}-\d{2}-\d{2})/', $nome, $matches);
            $dataFormatada = isset($matches[1], $matches[2])
                ? \Carbon\Carbon::createFromFormat('Y-m-d H-i-s', $matches[1] . ' ' . $matches[2])->format('d/m/Y H:i:s')
                : date('d/m/Y H:i:s', $data);

            $backups[] = [
                'nome'          => $nome,
                'tamanho'       => $this->formatarTamanho($tamanho),
                'tamanho_bytes' => $tamanho,
                'data'          => $dataFormatada,
                'timestamp'     => $data,
                'url_download'  => route('config.backups.download', ['arquivo' => $nome]),
            ];
        }

        return $backups;
    }

    private function gerarDumpSql(string $caminhoSaida): void
    {
        $config = config('database.connections.' . config('database.default'));

        $host   = $config['host']     ?? '127.0.0.1';
        $porta  = $config['port']     ?? 3306;
        $banco  = $config['database'] ?? '';
        $usuario= $config['username'] ?? '';
        $senha  = $config['password'] ?? '';

        // Tenta usar mysqldump se disponível
        $mysqldump = $this->encontrarMysqldump();

        if ($mysqldump) {
            $senhaArg = $senha ? "-p" . escapeshellarg($senha) : '';
            $cmd = sprintf(
                '%s -h %s -P %s -u %s %s --single-transaction --routines --triggers --add-drop-table %s > %s 2>&1',
                $mysqldump,
                escapeshellarg($host),
                escapeshellarg($porta),
                escapeshellarg($usuario),
                $senhaArg,
                escapeshellarg($banco),
                escapeshellarg($caminhoSaida)
            );
            exec($cmd, $output, $exitCode);

            if ($exitCode !== 0 || !file_exists($caminhoSaida) || filesize($caminhoSaida) < 100) {
                // Fallback para dump PHP
                $this->gerarDumpPhp($caminhoSaida);
            }
        } else {
            // Sem mysqldump — usa dump PHP via PDO
            $this->gerarDumpPhp($caminhoSaida);
        }
    }

    private function gerarDumpPhp(string $caminhoSaida): void
    {
        $handle = fopen($caminhoSaida, 'w');

        if (!$handle) {
            throw new \RuntimeException("Não foi possível criar o arquivo de backup em: {$caminhoSaida}");
        }

        $banco = config('database.connections.' . config('database.default') . '.database');

        // Cabeçalho do dump
        fwrite($handle, "-- ERParts Database Backup\n");
        fwrite($handle, "-- Gerado em: " . now()->format('Y-m-d H:i:s') . "\n");
        fwrite($handle, "-- Banco: {$banco}\n");
        fwrite($handle, "-- Servidor: " . gethostname() . "\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
        fwrite($handle, "SET NAMES utf8mb4;\n\n");

        // Lista todas as tabelas
        $tabelas = DB::select('SHOW TABLES');
        $chave   = 'Tables_in_' . $banco;

        foreach ($tabelas as $tabela) {
            $nomeTabela = $tabela->$chave;

            // CREATE TABLE
            $createResult = DB::select("SHOW CREATE TABLE `{$nomeTabela}`");
            $createSql    = $createResult[0]->{'Create Table'} ?? '';

            fwrite($handle, "-- Tabela: `{$nomeTabela}`\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$nomeTabela}`;\n");
            fwrite($handle, $createSql . ";\n\n");

            // INSERT DATA
            $registros = DB::table($nomeTabela)->get();

            if ($registros->isEmpty()) continue;

            $colunas = array_keys((array) $registros->first());
            $colunasStr = '`' . implode('`, `', $colunas) . '`';

            $lote = [];
            foreach ($registros as $registro) {
                $valores = array_map(function ($val) {
                    if ($val === null) return 'NULL';
                    if (is_numeric($val)) return $val;
                    return "'" . addslashes((string) $val) . "'";
                }, (array) $registro);

                $lote[] = '(' . implode(', ', $valores) . ')';

                // Escreve em lotes de 500 para economizar memória
                if (count($lote) >= 500) {
                    fwrite($handle, "INSERT INTO `{$nomeTabela}` ({$colunasStr}) VALUES\n" . implode(",\n", $lote) . ";\n");
                    $lote = [];
                }
            }

            if (!empty($lote)) {
                fwrite($handle, "INSERT INTO `{$nomeTabela}` ({$colunasStr}) VALUES\n" . implode(",\n", $lote) . ";\n");
            }

            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    private function comprimirParaZip(string $arquivoSql, string $arquivoZip, string $nomeInterno): void
    {
        $zip = new ZipArchive();

        if ($zip->open($arquivoZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Não foi possível criar o arquivo ZIP.");
        }

        $zip->addFile($arquivoSql, $nomeInterno . '.sql');
        $zip->close();
    }

    private function limparBackupsAntigos(): void
    {
        $dir      = storage_path('app/' . self::BACKUP_DIR);
        $arquivos = glob($dir . '/erparts_backup_*.sql.zip');

        if (!$arquivos || count($arquivos) <= self::MAX_BACKUPS) return;

        // Ordena do mais antigo para o mais recente e remove os excedentes
        usort($arquivos, fn($a, $b) => filemtime($a) - filemtime($b));
        $excedentes = array_slice($arquivos, 0, count($arquivos) - self::MAX_BACKUPS);

        foreach ($excedentes as $arquivo) {
            if (file_exists($arquivo)) unlink($arquivo);
        }
    }

    private function encontrarMysqldump(): ?string
    {
        $caminhos = [
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/opt/homebrew/bin/mysqldump',
        ];

        foreach ($caminhos as $caminho) {
            if (file_exists($caminho) && is_executable($caminho)) {
                return $caminho;
            }
        }

        // Tenta encontrar via which
        $which = shell_exec('which mysqldump 2>/dev/null');
        if ($which) return trim($which);

        return null;
    }

    private function formatarTamanho(int $bytes): string
    {
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576)   return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)      return number_format($bytes / 1024, 2) . ' KB';
        return $bytes . ' B';
    }
}
