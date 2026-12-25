<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    // Format: PREFIX/YYYYMM/0001, nomor urut per bulan untuk tiap jenis dokumen.
    public static function next(string $prefix, string $modelClass, string $column): string
    {
        $period = now()->format('Ym');
        $like = "{$prefix}/{$period}/%";

        return DB::transaction(function () use ($prefix, $period, $modelClass, $column, $like) {
            /** @var Model $modelClass */
            $last = $modelClass::query()->where($column, 'like', $like)->lockForUpdate()->orderByDesc('id')->value($column);
            $seq = $last ? ((int) substr($last, strrpos($last, '/') + 1)) + 1 : 1;

            return sprintf('%s/%s/%04d', $prefix, $period, $seq);
        });
    }
}
