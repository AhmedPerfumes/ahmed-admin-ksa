<?php

namespace App\Support;

/**
 * Normalizes Arabic text so searches are forgiving about spelling variants.
 * The PHP normalize() and the SQL sqlExpression() apply the SAME rules, so a
 * normalized keyword can be compared directly against a normalized column.
 *
 * Rules: strip diacritics + tatweel, أ/إ/آ/ٱ -> ا, ى -> ي, ة -> ه, ؤ -> و, ئ -> ي,
 * Arabic-Indic digits -> ASCII digits, drop spaces / hyphens / '&amp;' / '&'.
 */
class ArabicNormalizer
{
    /** Characters removed outright (harakat, superscript alef, tatweel). */
    private const STRIP = [
        "\u{064B}", "\u{064C}", "\u{064D}", "\u{064E}", "\u{064F}",
        "\u{0650}", "\u{0651}", "\u{0652}", "\u{0670}", "\u{0640}",
        ' ', '-', '&amp;', '&',
    ];

    /** Character => replacement. */
    private const MAP = [
        "\u{0623}" => "\u{0627}", // أ -> ا
        "\u{0625}" => "\u{0627}", // إ -> ا
        "\u{0622}" => "\u{0627}", // آ -> ا
        "\u{0671}" => "\u{0627}", // ٱ -> ا
        "\u{0649}" => "\u{064A}", // ى -> ي
        "\u{0629}" => "\u{0647}", // ة -> ه
        "\u{0624}" => "\u{0648}", // ؤ -> و
        "\u{0626}" => "\u{064A}", // ئ -> ي
        "\u{0660}" => '0', "\u{0661}" => '1', "\u{0662}" => '2', "\u{0663}" => '3', "\u{0664}" => '4',
        "\u{0665}" => '5', "\u{0666}" => '6', "\u{0667}" => '7', "\u{0668}" => '8', "\u{0669}" => '9',
    ];

    public static function hasArabic(?string $text): bool
    {
        return $text !== null && preg_match('/\p{Arabic}/u', $text) === 1;
    }

    public static function normalize(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(self::STRIP, '', $text);
        $text = strtr($text, self::MAP);

        return trim($text);
    }

    /**
     * SQL expression applying the same normalization to a column.
     * $column is a trusted identifier (never user input), e.g. "ec_products.name_ar".
     */
    public static function sqlExpression(string $column): string
    {
        $expr = "COALESCE({$column}, '')";

        foreach (self::STRIP as $char) {
            $expr = "REPLACE({$expr}, '" . addslashes($char) . "', '')";
        }
        foreach (self::MAP as $from => $to) {
            $expr = "REPLACE({$expr}, '{$from}', '{$to}')";
        }

        return $expr;
    }
}
