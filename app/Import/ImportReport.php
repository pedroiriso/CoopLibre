<?php

namespace App\Import;

final readonly class ImportReport
{
    public function __construct(
        public string $table,
        public int $sourceRows,
        public int $importedRows,
        public int $destinationRows,
        public int $replacementCharacters,
        public int $elapsedMilliseconds,
        public string $status,
        public string $detail = '',
    ) {}

    /** @return array<int, int|string> */
    public function toCsvRow(): array
    {
        return [
            $this->table,
            $this->sourceRows,
            $this->importedRows,
            $this->destinationRows,
            $this->replacementCharacters,
            $this->elapsedMilliseconds,
            $this->status,
            $this->detail,
        ];
    }
}
