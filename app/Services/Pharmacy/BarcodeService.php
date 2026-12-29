<?php

namespace App\Services\Pharmacy;

/**
 * Pure-PHP deterministic SVG barcode renderer (Code-39 standard compatible with USB keyboard scanners).
 * Zero external service or GD dependency; prints crisply at any DPI.
 */
class BarcodeService
{
    private const CODE39_MAP = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
        '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
        '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
        'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
        'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
        'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
        'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
        'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
        '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '$' => 'nwnwnwnnn',
        '/' => 'nwnwnnnwn', '+' => 'nwnnnwnwn', '%' => 'nnnwnwnwn', '*' => 'nwnnwnwnn',
    ];

    public function generateSvg(string $value, int $height = 46, int $narrow = 2, int $wide = 5): string
    {
        $sanitized = strtoupper(preg_replace('/[^0-9A-Z\-\. \$\/\+%]/', '-', trim($value)) ?? '0');
        $encoded = '*'.$sanitized.'*';

        $x = 6;
        $rects = '';
        $len = strlen($encoded);

        for ($i = 0; $i < $len; $i++) {
            $pattern = self::CODE39_MAP[$encoded[$i]] ?? self::CODE39_MAP['-'];
            for ($j = 0; $j < 9; $j++) {
                $width = $pattern[$j] === 'w' ? $wide : $narrow;
                if ($j % 2 === 0) {
                    $rects .= "<rect x=\"{$x}\" y=\"2\" width=\"{$width}\" height=\"{$height}\" fill=\"#0f172a\" />";
                }
                $x += $width;
            }
            $x += $narrow;
        }

        $totalWidth = $x + 6;
        $svgHeight = $height + 18;
        $safeText = htmlspecialchars($sanitized, ENT_QUOTES, 'UTF-8');

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$svgHeight}\" class=\"w-full max-w-[220px] h-auto\" role=\"img\" aria-label=\"Barcode {$safeText}\">{$rects}<text x=\"".($totalWidth / 2)."\" y=\"".($height + 14)."\" text-anchor=\"middle\" font-family=\"monospace\" font-size=\"10\" fill=\"#334155\">{$safeText}</text></svg>";
    }

    public function generateUniqueCode(string $prefix = 'FM'): string
    {
        return strtoupper($prefix.now()->format('ymd').random_int(1000, 9999));
    }
}
