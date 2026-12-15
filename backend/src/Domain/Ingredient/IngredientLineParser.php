<?php

declare(strict_types=1);

namespace Domain\Ingredient;

// Zerlegt Zeilen wie "1 ½ EL Öl, kalt gepresst".
final class IngredientLineParser
{
    private const UNITS = [
        'g' => 'g', 'gr' => 'g', 'gramm' => 'g', 'kg' => 'kg',
        'ml' => 'ml', 'l' => 'l', 'liter' => 'l',
        'el' => 'el', 'esslöffel' => 'el', 'tl' => 'tl', 'teelöffel' => 'tl',
        'prise' => 'prise', 'prisen' => 'prise', 'tasse' => 'tasse', 'tassen' => 'tasse',
        'stk' => 'stk', 'stück' => 'stk',
    ];

    // Mengenwörter ohne feste Umrechnung
    private const UNKNOWN_UNITS = [
        'bund', 'dose', 'dosen', 'zehe', 'zehen', 'packung', 'packungen', 'pck', 'päckchen',
        'becher', 'glas', 'zweig', 'zweige', 'scheibe', 'scheiben', 'handvoll', 'etwas',
    ];

    private const FRACTIONS = ['½' => 0.5, '¼' => 0.25, '¾' => 0.75, '⅓' => 1 / 3, '⅔' => 2 / 3];

    private const NUMBER = '(?:\d+\s+\d+\/\d+|\d+\/[1-9]\d*|\d+(?:[.,]\d+)?(?:\s*[½¼¾⅓⅔])?|[½¼¾⅓⅔])';

    public function parse(string $line): ParsedLine
    {
        $text = (string) preg_replace('/\([^)]*\)/u', '', $line);
        $text = (string) preg_replace('/,\s+.*$/u', '', $text);
        $text = trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));

        $amount = null;
        $pattern = '/^(?:ca\.\s*)?('.self::NUMBER.')(?:\s*[-–]\s*('.self::NUMBER.'))?\s*/u';
        if (preg_match($pattern, $text, $m)) {
            // bei "2-3" die obere Grenze
            $amount = $this->number($m[2] ?? $m[1]);
            $text = substr($text, strlen($m[0]));
        }

        [$first, $rest] = array_pad(explode(' ', $text, 2), 2, '');
        $word = rtrim(mb_strtolower($first), '.');

        if ($rest !== '' && isset(self::UNITS[$word])) {
            return new ParsedLine($amount, self::UNITS[$word], $rest);
        }
        if ($rest !== '' && in_array($word, self::UNKNOWN_UNITS, true)) {
            return new ParsedLine($amount, null, $rest);
        }

        return new ParsedLine($amount, $amount === null ? null : 'stk', $text);
    }

    private function number(string $raw): float
    {
        $sum = 0.0;
        foreach (self::FRACTIONS as $char => $value) {
            if (str_contains($raw, $char)) {
                $sum += $value;
                $raw = str_replace($char, '', $raw);
            }
        }
        foreach (preg_split('/\s+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            [$num, $den] = array_pad(explode('/', str_replace(',', '.', $part)), 2, '1');
            $sum += (float) $num / (float) $den;
        }

        return $sum;
    }
}
