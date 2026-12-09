<?php

namespace App\Import;

use Closure;
use DateTimeInterface;
use PDO;
use RuntimeException;
use Throwable;

final class FirebirdToMySqlImporter
{
    private const BATCH_SIZE = 500;

    /**
     * @param  array<int, string>  $tables
     * @param  null|Closure(string):void  $progress
     * @return array<int, ImportReport>
     */
    public function run(
        PDO $source,
        PDO $destination,
        array $tables,
        bool $execute,
        bool $replace,
        ?Closure $progress = null,
    ): array {
        $reports = [];

        $destination->exec('SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        $destination->exec("SET SESSION sql_mode = CONCAT_WS(',', @@SESSION.sql_mode, 'NO_AUTO_VALUE_ON_ZERO')");

        if ($execute) {
            $destination->exec('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            foreach ($tables as $table) {
                $table = strtoupper(trim($table));
                $started = hrtime(true);
                $sourceRows = 0;
                $importedRows = 0;
                $destinationRows = 0;
                $replacementCharacters = 0;

                try {
                    $columns = $this->sourceColumns($source, $table);
                    $this->assertDestinationColumnsExist($destination, $table, $columns);
                    $sourceRows = $this->countRows($source, $table, true);
                    $destinationRows = $this->countRows($destination, $table, false);

                    if (! $execute) {
                        $reports[] = $this->report($table, $sourceRows, 0, $destinationRows, 0, $started, 'ready');
                        if ($progress !== null) {
                            $progress("{$table}: {$sourceRows} filas listas para copiar");
                        }

                        continue;
                    }

                    if ($destinationRows > 0 && ! $replace) {
                        throw new RuntimeException("La tabla MySQL {$table} ya contiene {$destinationRows} filas. Usá --replace únicamente sobre una copia autorizada.");
                    }

                    $destination->beginTransaction();
                    if ($replace) {
                        $destination->exec('DELETE FROM '.$this->quoteMySql($table));
                    }

                    [$importedRows, $replacementCharacters] = $this->copyRows(
                        $source,
                        $destination,
                        $table,
                        $columns,
                    );

                    $destinationRows = $this->countRows($destination, $table, false);
                    if ($sourceRows !== $importedRows || $sourceRows !== $destinationRows) {
                        throw new RuntimeException(
                            "No coinciden los conteos: Firebird={$sourceRows}, procesadas={$importedRows}, MySQL={$destinationRows}",
                        );
                    }

                    if ($replacementCharacters > 0) {
                        throw new RuntimeException("Se detectaron {$replacementCharacters} caracteres de reemplazo U+FFFD.");
                    }

                    $destination->commit();
                    $reports[] = $this->report(
                        $table,
                        $sourceRows,
                        $importedRows,
                        $destinationRows,
                        $replacementCharacters,
                        $started,
                        'ok',
                    );
                    if ($progress !== null) {
                        $progress("{$table}: {$destinationRows} filas verificadas");
                    }
                } catch (Throwable $error) {
                    if ($destination->inTransaction()) {
                        $destination->rollBack();
                    }

                    $reports[] = $this->report(
                        $table,
                        $sourceRows,
                        $importedRows,
                        $destinationRows,
                        $replacementCharacters,
                        $started,
                        'error',
                        $this->sanitizeError($error->getMessage()),
                    );

                    throw new FirebirdImportException(
                        "Falló la importación de {$table}: ".$this->sanitizeError($error->getMessage()),
                        $reports,
                        $error,
                    );
                }
            }
        } finally {
            if ($execute) {
                $destination->exec('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        return $reports;
    }

    /** @return array<int, string> */
    private function sourceColumns(PDO $source, string $table): array
    {
        $statement = $source->prepare(<<<'SQL'
            SELECT TRIM(rf.rdb$field_name)
            FROM rdb$relation_fields rf
            WHERE rf.rdb$relation_name = ?
            ORDER BY rf.rdb$field_position
            SQL);
        $statement->execute([$table]);
        $columns = $statement->fetchAll(PDO::FETCH_COLUMN);

        if ($columns === []) {
            throw new RuntimeException("Firebird no contiene la tabla {$table}.");
        }

        return array_map(static fn (mixed $column): string => trim((string) $column), $columns);
    }

    /** @param array<int, string> $sourceColumns */
    private function assertDestinationColumnsExist(PDO $destination, string $table, array $sourceColumns): void
    {
        $statement = $destination->prepare(<<<'SQL'
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
            ORDER BY ORDINAL_POSITION
            SQL);
        $statement->execute([$table]);
        $destinationColumns = array_map('strtoupper', $statement->fetchAll(PDO::FETCH_COLUMN));

        if ($destinationColumns === []) {
            throw new RuntimeException("MySQL no contiene la tabla {$table}. Ejecutá las migraciones antes de importar.");
        }

        $missing = array_diff(array_map('strtoupper', $sourceColumns), $destinationColumns);
        if ($missing !== []) {
            throw new RuntimeException('Faltan columnas en MySQL: '.implode(', ', $missing));
        }
    }

    /**
     * @param  array<int, string>  $columns
     * @return array{int, int}
     */
    private function copyRows(PDO $source, PDO $destination, string $table, array $columns): array
    {
        $sourceColumns = implode(', ', array_map($this->quoteFirebird(...), $columns));
        $read = $source->query('SELECT '.$sourceColumns.' FROM '.$this->quoteFirebird($table));
        $batch = [];
        $imported = 0;
        $replacementCharacters = 0;

        while (($row = $read->fetch(PDO::FETCH_ASSOC)) !== false) {
            $normalized = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? $row[strtolower($column)] ?? null;
                $replacementCharacters += $this->countReplacementCharacters($value);
                $normalized[] = $this->normalizeValue($value);
            }
            $batch[] = $normalized;

            if (count($batch) >= self::BATCH_SIZE) {
                $this->insertBatch($destination, $table, $columns, $batch);
                $imported += count($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $this->insertBatch($destination, $table, $columns, $batch);
            $imported += count($batch);
        }

        return [$imported, $replacementCharacters];
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function insertBatch(PDO $destination, string $table, array $columns, array $rows): void
    {
        $columnList = implode(', ', array_map($this->quoteMySql(...), $columns));
        $rowPlaceholder = '('.implode(', ', array_fill(0, count($columns), '?')).')';
        $placeholders = implode(', ', array_fill(0, count($rows), $rowPlaceholder));
        $statement = $destination->prepare(
            'INSERT INTO '.$this->quoteMySql($table)." ({$columnList}) VALUES {$placeholders}",
        );

        $values = [];
        foreach ($rows as $row) {
            array_push($values, ...$row);
        }
        $statement->execute($values);
    }

    private function normalizeValue(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format($value->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i:s.u');
        }

        if (is_resource($value)) {
            return stream_get_contents($value);
        }

        return $value;
    }

    private function countReplacementCharacters(mixed $value): int
    {
        return is_string($value) ? substr_count($value, "\u{FFFD}") : 0;
    }

    private function countRows(PDO $connection, string $table, bool $firebird): int
    {
        $identifier = $firebird ? $this->quoteFirebird($table) : $this->quoteMySql($table);

        return (int) $connection->query("SELECT COUNT(*) FROM {$identifier}")->fetchColumn();
    }

    private function report(
        string $table,
        int $sourceRows,
        int $importedRows,
        int $destinationRows,
        int $replacementCharacters,
        int $started,
        string $status,
        string $detail = '',
    ): ImportReport {
        return new ImportReport(
            $table,
            $sourceRows,
            $importedRows,
            $destinationRows,
            $replacementCharacters,
            (int) ((hrtime(true) - $started) / 1_000_000),
            $status,
            $detail,
        );
    }

    private function quoteFirebird(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    private function quoteMySql(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    private function sanitizeError(string $message): string
    {
        return preg_replace('/(?i)(password|pwd)\s*=\s*[^\s;]+/', '$1=***', $message) ?? 'Error de importación';
    }
}
