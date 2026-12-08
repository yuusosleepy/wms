<?php

namespace App\Support;

class BarcodeSvg
{
    private const MAP = [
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

    /**
     * Render a scannable Code 39 SVG barcode.
     */
    public static function render(string $code, int $height = 54, int $narrowWidth = 2): string
    {
        $sanitized = strtoupper(preg_replace('/[^A-Z0-9\-\.\ \$\/\+%]/i', '-', trim($code)));
        if ($sanitized === '') {
            $sanitized = '0000';
        }

        $encoded = '*' . $sanitized . '*';
        $wideWidth = $narrowWidth * 3;
        $x = 8; // quiet zone
        $rects = '';

        $len = strlen($encoded);
        for ($i = 0; $i < $len; $i++) {
            $char = $encoded[$i];
            $pattern = self::MAP[$char] ?? self::MAP['-'];

            for ($j = 0; $j < 9; $j++) {
                $w = $pattern[$j] === 'w' ? $wideWidth : $narrowWidth;
                if ($j % 2 === 0) {
                    $rects .= "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$height}\" fill=\"#0f172a\"/>";
                }
                $x += $w;
            }
            // Inter-character narrow gap
            $x += $narrowWidth;
        }

        $totalWidth = $x + 8;

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$height}\" style=\"max-width:100%; height:{$height}px; display:block; margin:0 auto;\">{$rects}</svg>";
    }
}
