<?php

namespace App\Support;

/**
 * Urutan kandidat kode 3 karakter dari daftar kata (sudah bersih dari pemisah dan awalan).
 * Dipakai bersama oleh kode brand dan kode customer.
 */
class CodeCandidates
{
    private const VOWELS = ['A', 'E', 'I', 'O', 'U'];

    /**
     * @param  array<int, string>  $words  kata huruf kapital (A-Z, 0-9)
     * @param  bool  $companyInitials  tambahkan inisial 3 kata pertama di urutan paling depan (hanya bila ada tepat/lebih dari 3 kata)
     * @return array<int, string> kandidat unik berurutan, semuanya 3 karakter; kosong bila tidak ada kata
     */
    public static function fromWords(array $words, bool $companyInitials = false): array
    {
        $clean = implode('', $words);
        if ($clean === '') {
            return [];
        }

        $candidates = [];

        // 0. Khusus perusahaan: inisial 3 kata pertama (tanpa pengisian).
        if ($companyInitials && count($words) >= 3) {
            $candidates[] = self::initials(array_slice($words, 0, 3));
        }

        // 1. Tiga huruf pertama.
        $candidates[] = substr($clean, 0, 3);

        // 2. Inisial kata (maks. 3 kata), lalu huruf kedua dan seterusnya dari kata pertama.
        $initials = self::initials(array_slice($words, 0, 3));
        for ($i = 1; strlen($initials) < 3 && $i < strlen($words[0]); $i++) {
            $initials .= $words[0][$i];
        }
        $candidates[] = $initials;

        // 3. Huruf pertama + 2 konsonan berikutnya (dalam 12 huruf pertama, urutan posisi asli).
        $head = substr($clean, 0, 12);
        $consonants = [];
        for ($i = 1; $i < strlen($head); $i++) {
            if (ctype_alpha($head[$i]) && ! in_array($head[$i], self::VOWELS, true)) {
                $consonants[] = $i;
            }
        }
        foreach ($consonants as $a => $i) {
            foreach (array_slice($consonants, $a + 1) as $j) {
                $candidates[] = $head[0] . $head[$i] . $head[$j];
            }
        }

        // 4. Semua kombinasi 3 huruf dari 12 huruf pertama.
        $length = strlen($head);
        for ($i = 0; $i < $length; $i++) {
            for ($j = $i + 1; $j < $length; $j++) {
                for ($k = $j + 1; $k < $length; $k++) {
                    $candidates[] = $head[$i] . $head[$j] . $head[$k];
                }
            }
        }

        // 5. Fallback untuk nama sangat pendek: tambahkan X di belakang.
        $candidates[] = str_pad($clean, 3, 'X');

        return array_values(array_unique(array_filter(
            $candidates,
            fn ($code) => strlen($code) === 3
        )));
    }

    /** @param  array<int, string>  $words */
    private static function initials(array $words): string
    {
        return implode('', array_map(fn ($word) => $word[0], $words));
    }
}
