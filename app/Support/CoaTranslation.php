<?php

namespace App\Support;

/**
 * Terjemahan nilai Specification / Results pada COA produk jadi (Indonesia <-> Inggris).
 * Sumber kamus: lang/en/coa.php dan lang/id/coa.php (kunci slug yang sama).
 * Parameter COA: Appearance (Bentuk), Color (Warna), Odor (Bau); parameter lain tidak diterjemahkan.
 */
class CoaTranslation
{
    private static array $cache = [];

    /** Pasangan [Indonesia, Inggris] untuk satu parameter; kosong bila parameter tidak punya kamus. */
    public static function pairs(string $parameter): array
    {
        if (isset(self::$cache[$parameter])) {
            return self::$cache[$parameter];
        }

        $key = 'coa.' . strtolower($parameter);
        $en = trans($key, [], 'en');
        $id = trans($key, [], 'id');
        $pairs = [];

        if (is_array($en) && is_array($id)) {
            foreach ($en as $slug => $enText) {
                foreach ((array) ($id[$slug] ?? []) as $idText) {
                    $pairs[] = [$idText, $enText];
                }
            }
        }

        return self::$cache[$parameter] = $pairs;
    }

    public static function hasDictionary(string $parameter): bool
    {
        return self::pairs($parameter) !== [];
    }

    /** Nama parameter pada bahasa tertentu (mis. Color -> Warna / Colour); null bila tidak ada. */
    public static function parameterLabel(string $parameter, string $locale): ?string
    {
        $label = trans('coa.parameter.' . $parameter, [], $locale);

        return str_starts_with((string) $label, 'coa.parameter.') ? null : $label;
    }

    private static function normalize(?string $value): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $value)));
    }

    /** Indonesia -> Inggris; nilai yang tidak dikenal dikembalikan apa adanya. */
    public static function toEnglish(string $parameter, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }
        $key = self::normalize($value);
        foreach (self::pairs($parameter) as [$id, $en]) {
            if (self::normalize($id) === $key) {
                return $en;
            }
        }

        return $value;
    }

    /** Inggris -> Indonesia; nilai yang tidak dikenal dikembalikan apa adanya. */
    public static function toIndonesian(string $parameter, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return $value;
        }
        $key = self::normalize($value);
        foreach (self::pairs($parameter) as [$id, $en]) {
            if (self::normalize($en) === $key) {
                return $id;
            }
        }

        return $value;
    }
}
