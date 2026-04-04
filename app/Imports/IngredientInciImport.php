<?php

namespace App\Imports;

use App\Models\IngredientInciMap;
use App\Models\IngredientMaster;
use App\Models\IngredientFunction;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Http\UploadedFile;

class IngredientInciImport
{
    /**
     * Parse file Excel dan kembalikan hasil analisa tanpa menyimpan ke DB.
     * Return array:
     *   valid     => baris siap simpan
     *   duplicate => baris yang sudah ada di DB
     *   errors    => baris dengan data tidak valid
     */
    public function preview(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $rows        = $spreadsheet->getActiveSheet()->toArray();

        if (empty($rows)) {
            throw new \Exception('File Excel kosong atau tidak dapat dibaca');
        }

        $rawHeaders = array_shift($rows);
        $headers    = array_map(fn($h) => strtolower(trim((string)$h)), $rawHeaders);

        $required = ['ingredient_master_id', 'inci_name', 'percentage_breakdown', 'function_id'];
        foreach ($required as $col) {
            if (!in_array($col, $headers)) {
                throw new \Exception("Kolom '{$col}' tidak ditemukan. Gunakan template yang benar.");
            }
        }

        // Cache lookup
        $ingredients    = IngredientMaster::pluck('name', 'id')->toArray();
        $functions      = IngredientFunction::pluck('function_name', 'id')->toArray();
        $existingKeys   = IngredientInciMap::selectRaw('CONCAT(ingredient_master_id, "-", inci_name) as ukey')
                            ->pluck('ukey')->flip()->toArray();

        $valid = $duplicate = $errors = [];

        foreach ($rows as $index => $row) {
            if (empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) continue;

            $rowNumber = $index + 2;
            $data      = array_combine($headers, $row);

            $masterId   = trim((string)($data['ingredient_master_id']  ?? ''));
            $inciName   = trim((string)($data['inci_name']             ?? ''));
            $pct        = trim((string)($data['percentage_breakdown']  ?? ''));
            $funcId     = trim((string)($data['function_id']           ?? ''));

            $rowErrors = [];

            if ($masterId === '' || !is_numeric($masterId)) {
                $rowErrors[] = 'ingredient_master_id harus angka';
            } elseif (!isset($ingredients[(int)$masterId])) {
                $rowErrors[] = "ingredient_master_id {$masterId} tidak ditemukan";
            }

            if ($inciName === '') $rowErrors[] = 'inci_name kosong';

            if ($pct === '' || !is_numeric($pct)) {
                $rowErrors[] = 'percentage_breakdown harus angka';
            } elseif ((float)$pct < 0 || (float)$pct > 100) {
                $rowErrors[] = 'percentage_breakdown harus 0–100';
            }

            if ($funcId === '' || !is_numeric($funcId)) {
                $rowErrors[] = 'function_id harus angka';
            } elseif (!isset($functions[(int)$funcId])) {
                $rowErrors[] = "function_id {$funcId} tidak ditemukan";
            }

            if (!empty($rowErrors)) {
                $errors[] = [
                    'row'          => $rowNumber,
                    'master_id'    => $masterId,
                    'inci_name'    => $inciName,
                    'pct'          => $pct,
                    'func_id'      => $funcId,
                    'errors'       => $rowErrors,
                ];
                continue;
            }

            $ukey = (int)$masterId . '-' . $inciName;
            $entry = [
                'row'                  => $rowNumber,
                'ingredient_master_id' => (int)$masterId,
                'ingredient_name'      => $ingredients[(int)$masterId],
                'inci_name'            => $inciName,
                'percentage_breakdown' => (float)$pct,
                'function_id'          => (int)$funcId,
                'function_name'        => $functions[(int)$funcId],
            ];

            if (isset($existingKeys[$ukey])) {
                $duplicate[] = $entry;
            } else {
                $valid[] = $entry;
                // tandai agar baris duplikat dalam file yang sama juga terdeteksi
                $existingKeys[$ukey] = true;
            }
        }

        return compact('valid', 'duplicate', 'errors');
    }

    /**
     * Simpan baris yang sudah divalidasi (array dari preview['valid']).
     */
    public function confirmSave(array $rows): int
    {
        $saved = 0;
        foreach ($rows as $row) {
            IngredientInciMap::firstOrCreate(
                [
                    'ingredient_master_id' => $row['ingredient_master_id'],
                    'inci_name'            => $row['inci_name'],
                ],
                [
                    'percentage_breakdown' => $row['percentage_breakdown'],
                    'function_id'          => $row['function_id'],
                ]
            );
            $saved++;
        }
        return $saved;
    }
}
