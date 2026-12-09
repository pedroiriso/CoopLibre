<?php

namespace App\Console\Commands;

use App\Import\FirebirdImportException;
use App\Import\FirebirdToMySqlImporter;
use App\Import\ImportReport;
use Illuminate\Console\Command;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class ImportFirebirdToMySql extends Command
{
    protected $signature = 'cooplibre:import-firebird
        {--execute : Copia los datos; sin esta opción sólo valida y cuenta}
        {--replace : Vacía cada tabla de compatibilidad antes de copiarla}
        {--tables= : Lista de tablas separadas por coma; por defecto usa las 83 tablas conocidas}';

    protected $description = 'Valida o copia una base Firebird a un servidor MySQL sin guardar credenciales';

    public function handle(FirebirdToMySqlImporter $importer): int
    {
        $execute = (bool) $this->option('execute');
        $replace = (bool) $this->option('replace');
        $source = null;
        $reports = [];

        $this->newLine();
        $this->components->info($execute ? 'Importación Firebird → MySQL' : 'Simulación Firebird → MySQL');
        $this->line('Firebird se abrirá mediante una transacción READ ONLY. Las contraseñas no se guardan.');

        $firebirdHost = $this->ask('Servidor Firebird', '127.0.0.1');
        $firebirdPort = $this->ask('Puerto Firebird', '3050');
        $firebirdDatabase = $this->ask('Ruta absoluta o alias de la base Firebird');
        $firebirdUser = $this->ask('Usuario Firebird', 'SYSDBA');
        $firebirdPassword = $this->secret('Contraseña Firebird');
        $firebirdCharset = strtoupper((string) $this->choice(
            'Codificación de lectura Firebird',
            ['WIN1252', 'UTF8', 'ISO8859_1'],
            'WIN1252',
        ));

        $mysqlHost = $this->ask('Servidor MySQL', '127.0.0.1');
        $mysqlPort = $this->ask('Puerto MySQL', '3306');
        $mysqlDatabase = $this->ask('Base MySQL de destino', 'cooplibre');
        $mysqlUser = $this->ask('Usuario MySQL', 'cooplibre');
        $mysqlPassword = $this->secret('Contraseña MySQL');

        if ($firebirdDatabase === null || $firebirdDatabase === '') {
            $this->components->error('La ruta o alias de Firebird es obligatorio.');

            return self::FAILURE;
        }

        if ($execute) {
            $this->components->warn('La operación escribirá en MySQL. Firebird seguirá siendo sólo lectura.');
            if ($replace) {
                $this->components->warn('El modo --replace eliminará primero el contenido de cada tabla de compatibilidad seleccionada.');
            }

            if (! $this->confirm('¿Confirmás que la base MySQL indicada es una copia autorizada para esta importación?', false)) {
                $this->components->info('Importación cancelada sin cambios.');

                return self::SUCCESS;
            }
        }

        try {
            $source = $this->connectFirebird(
                (string) $firebirdHost,
                (int) $firebirdPort,
                (string) $firebirdDatabase,
                (string) $firebirdUser,
                (string) $firebirdPassword,
                $firebirdCharset,
            );
            $destination = $this->connectMySql(
                (string) $mysqlHost,
                (int) $mysqlPort,
                (string) $mysqlDatabase,
                (string) $mysqlUser,
                (string) $mysqlPassword,
            );

            $tables = $this->tables();
            $reports = $importer->run(
                $source,
                $destination,
                $tables,
                $execute,
                $replace,
                fn (string $message) => $this->line($message),
            );

            $reportPath = $this->writeReport($reports, $execute ? 'import' : 'dry-run');
            $this->newLine();
            $this->components->info($execute ? 'Importación verificada.' : 'Simulación completada; no se modificó MySQL.');
            $this->line("Informe: {$reportPath}");

            return self::SUCCESS;
        } catch (FirebirdImportException $error) {
            $reports = $error->reports;
            $reportPath = $this->writeReport($reports, $execute ? 'import-failed' : 'dry-run-failed');
            $this->components->error($this->sanitizeError($error->getMessage()));
            $this->line("Informe parcial: {$reportPath}");

            return self::FAILURE;
        } catch (Throwable $error) {
            $this->components->error($this->sanitizeError($error->getMessage()));

            return self::FAILURE;
        } finally {
            if ($source instanceof PDO && $source->inTransaction()) {
                $source->rollBack();
            }
            $firebirdPassword = null;
            $mysqlPassword = null;
        }
    }

    private function connectFirebird(
        string $host,
        int $port,
        string $database,
        string $user,
        string $password,
        string $charset,
    ): PDO {
        if (! extension_loaded('pdo_firebird')) {
            throw new RuntimeException('Falta la extensión PHP pdo_firebird. Consultá docs/IMPORT_FIREBIRD.md.');
        }

        $hostPart = str_contains($host, ':') && ! str_starts_with($host, '[') ? "[{$host}]" : $host;
        $dsn = "firebird:dbname={$hostPart}/{$port}:{$database};charset={$charset};dialect=3";
        $connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        try {
            $connection->exec('SET TRANSACTION READ ONLY WAIT ISOLATION LEVEL READ COMMITTED RECORD_VERSION');
        } catch (PDOException $error) {
            throw new RuntimeException('No fue posible abrir una transacción Firebird de sólo lectura.', 0, $error);
        }

        return $connection;
    }

    private function connectMySql(
        string $host,
        int $port,
        string $database,
        string $user,
        string $password,
    ): PDO {
        if (! extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Falta la extensión PHP pdo_mysql.');
        }

        return new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ],
        );
    }

    /** @return array<int, string> */
    private function tables(): array
    {
        $requested = trim((string) $this->option('tables'));
        if ($requested !== '') {
            return array_values(array_filter(array_map(
                static fn (string $table): string => strtoupper(trim($table)),
                explode(',', $requested),
            )));
        }

        $path = base_path('tools/migration/import-order-83-tables.txt');
        $tables = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($tables === false || $tables === []) {
            throw new RuntimeException("No se pudo leer el orden de tablas: {$path}");
        }

        return array_values(array_map('trim', $tables));
    }

    /** @param array<int, ImportReport> $reports */
    private function writeReport(array $reports, string $mode): string
    {
        $directory = storage_path('app/private/imports');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException("No se pudo crear {$directory}");
        }

        $path = $directory.'/firebird-mysql-'.$mode.'-'.now()->format('Ymd-His').'.csv';
        $stream = fopen($path, 'wb');
        if ($stream === false) {
            throw new RuntimeException("No se pudo escribir {$path}");
        }

        fputcsv($stream, ['table', 'source_rows', 'imported_rows', 'destination_rows', 'replacement_chars', 'elapsed_ms', 'status', 'detail']);
        foreach ($reports as $report) {
            fputcsv($stream, $report->toCsvRow());
        }
        fclose($stream);
        chmod($path, 0600);

        return $path;
    }

    private function sanitizeError(string $message): string
    {
        return preg_replace('/(?i)(password|pwd)\s*=\s*[^\s;]+/', '$1=***', $message) ?? 'Error de conexión';
    }
}
