<?php

namespace App\Support;

/**
 * Membuat kode customer (code_cust) dari nama customer.
 * Aturan: nama sangat pendek (<= 5 huruf) dipakai utuh; selain itu huruf pertama + 2 konsonan berikutnya.
 * Bentrok dengan kode yang sudah ada diberi akhiran -001, -002, dst.
 */
class CustomerCodeGenerator
{
    private const VOWELS = ['A', 'E', 'I', 'O', 'U', 'Y'];

    public static function base(string $name): string
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($name));
        if ($letters === '') {
            return '';
        }

        if (strlen($letters) <= 5) {
            return $letters;
        }

        $code = $letters[0];
        $picked = 0;
        for ($i = 1; $i < strlen($letters) && $picked < 2; $i++) {
            if (! in_array($letters[$i], self::VOWELS, true)) {
                $code .= $letters[$i];
                $picked++;
            }
        }

        return $code;
    }

    /** @param  array<int, string>  $taken  kode yang sudah dipakai */
    public static function make(string $name, array $taken = []): string
    {
        $base = self::base($name);
        if ($base === '' || ! in_array($base, $taken, true)) {
            return $base;
        }

        for ($n = 1; $n <= 999; $n++) {
            $candidate = $base . '-' . str_pad((string) $n, 3, '0', STR_PAD_LEFT);
            if (! in_array($candidate, $taken, true)) {
                return $candidate;
            }
        }

        return $base;
    }
}
