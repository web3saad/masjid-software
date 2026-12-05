<?php

namespace App\Core\Support\Text;

use Normalizer;

/**
 * Normalises names so the same name typed on different keyboards matches.
 *
 * - Unicode NFC.
 * - Malayalam: old-style chillu sequences (consonant + virama + ZWJ) become the
 *   atomic chillu letters U+0D7A–U+0D7F.
 * - For search keys: lower-case, joiners removed, whitespace collapsed.
 */
final class TextNormalizer
{
    private const CHILLU = [
        "\u{0D23}\u{0D4D}\u{200D}" => "\u{0D7A}", // ണ് → ൺ
        "\u{0D28}\u{0D4D}\u{200D}" => "\u{0D7B}", // ന് → ൻ
        "\u{0D30}\u{0D4D}\u{200D}" => "\u{0D7C}", // ര് → ർ
        "\u{0D32}\u{0D4D}\u{200D}" => "\u{0D7D}", // ല് → ൽ
        "\u{0D33}\u{0D4D}\u{200D}" => "\u{0D7E}", // ള് → ൾ
        "\u{0D15}\u{0D4D}\u{200D}" => "\u{0D7F}", // ക് → ൿ
    ];

    /**
     * Clean text for storage (keeps case and meaningful characters).
     */
    public static function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = Normalizer::normalize($text, Normalizer::FORM_C) ?: $text;
        $text = strtr($text, self::CHILLU);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Key used for duplicate detection and search.
     */
    public static function searchKey(?string $text): string
    {
        $text = self::clean($text) ?? '';
        $text = str_replace(["\u{200D}", "\u{200C}"], '', $text);
        $text = preg_replace('/[.,\'"()\-]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return mb_strtolower(trim($text));
    }
}
