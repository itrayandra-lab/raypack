<?php

namespace App\Support;

/**
 * Membuat kode brand 3 karakter dari nama brand.
 */
class BrandCodeGenerator
{
    /** @return array<int, string> kandidat unik berurutan, semuanya 3 karakter; kosong bila nama tidak valid */
    public static function candidates(string $name): array
    {
        $words = preg_split('/[^A-Z0-9]+/', strtoupper($name), -1, PREG_SPLIT_NO_EMPTY);

        return CodeCandidates::fromWords($words);
    }
}
