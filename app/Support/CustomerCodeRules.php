<?php

namespace App\Support;

/**
 * Aturan kode customer (m_customer.code_cust): tepat 3 karakter huruf kapital atau angka.
 */
class CustomerCodeRules
{
    /** Awalan perusahaan; kalau di kata pertama, dipakai sebagai jalur A (inisial 3 kata pertama). */
    private const COMPANY_PREFIXES = ['PT', 'CV', 'UD', 'PD', 'FA', 'YAYASAN', 'KOPERASI'];

    /** Awalan sapaan/perorangan; dibuang hanya jika berada di kata pertama. */
    private const HONORIFIC_PREFIXES = ['BU', 'IBU', 'PAK', 'BAPAK', 'PA', 'PROF', 'DR', 'DRA', 'KO', 'OM', 'IR', 'H', 'HJ'];

    public const FORMAT_PATTERN = '/^[A-Z0-9]{3}$/';

    /** @return array<int, string> kandidat berurutan; kosong bila nama tidak menghasilkan huruf/angka */
    public static function candidates(string $name): array
    {
        $words = preg_split('/[^A-Z0-9]+/', strtoupper($name), -1, PREG_SPLIT_NO_EMPTY);

        $isCompany = $words !== [] && in_array($words[0], self::COMPANY_PREFIXES, true);
        if ($isCompany) {
            array_shift($words);
        }

        while ($words !== [] && in_array($words[0], self::HONORIFIC_PREFIXES, true)) {
            array_shift($words);
        }

        return CodeCandidates::fromWords($words, $isCompany);
    }
}
