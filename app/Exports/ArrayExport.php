<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ArrayExport implements FromArray, WithHeadings
{
    public function __construct(private array $headings, private array $rows) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function array(): array
    {
        // Teks dari data master tidak boleh dibaca Excel sebagai rumus.
        return array_map(fn (array $row) => array_map(
            fn ($cell) => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell,
            $row,
        ), $this->rows);
    }
}
