<?php

namespace App\Ocr;

use Normalizer;

/**
 * Cleans up Tesseract output for Sorani Kurdish.
 *
 * It does not merge "ه" (U+0647) and "ە" (U+06D5), which are distinct Sorani letters,
 * and it keeps ZWNJ (U+200C), which changes how words are joined on screen.
 */
class SoraniNormalizer
{
    /**
     * Arabic-script look-alikes mapped to the Sorani letters.
     */
    private const array LETTER_MAP = [
        "\u{064A}" => "\u{06CC}", // Arabic yeh → Farsi yeh
        "\u{0649}" => "\u{06CC}", // alef maksura → Farsi yeh
        "\u{0643}" => "\u{06A9}", // Arabic kaf → keheh
        "\u{0640}" => '',         // tatweel
    ];

    #[\NoDiscard]
    public function normalize(string $text): string
    {
        return $text
            |> $this->toNfc(...)
            |> $this->mapLetters(...)
            |> $this->normalizeLines(...);
    }

    private function toNfc(string $text): string
    {
        return Normalizer::normalize($text, Normalizer::FORM_C) ?: $text;
    }

    private function mapLetters(string $text): string
    {
        return strtr($text, self::LETTER_MAP);
    }

    /**
     * Collapse repeated spaces and trim each line, keep line breaks, and drop trailing empty lines.
     */
    private function normalizeLines(string $text): string
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        $lines = array_map(
            fn (string $line): string => trim((string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $line), " \t\f\v\0"),
            $lines,
        );

        while ($lines !== [] && array_last($lines) === '') {
            array_pop($lines);
        }

        return implode("\n", $lines);
    }
}
