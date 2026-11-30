<?php
declare(strict_types=1);

/**
 * Server-side image CAPTCHA. The answer lives only in the session.
 *
 * The picture is drawn with GD when the extension is available. When GD is
 * missing the same 200x60 PNG is written by hand (bitmap font + zlib), so the
 * CAPTCHA keeps working on a stock PHP build with no image extension.
 */

function captcha_refresh(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $answer = '';
    for ($i = 0; $i < 6; $i++) {
        $answer .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha_answer'] = $answer;
    return $answer;
}

function captcha_verify(?string $submitted): bool
{
    $expected = $_SESSION['captcha_answer'] ?? '';
    captcha_refresh(); // a new image/answer after every attempt
    return $expected !== '' && is_string($submitted)
        && hash_equals($expected, strtoupper(trim($submitted)));
}

/** Render a 200x60 PNG with jittered characters, noise lines and dots. */
function captcha_image(string $answer): void
{
    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (function_exists('imagecreatetruecolor')) {
        captcha_image_gd($answer);
        return;
    }

    echo captcha_image_png($answer);
}

/** GD version (used when the image extension is enabled). */
function captcha_image_gd(string $answer): void
{
    $width = 200;
    $height = 60;
    $im = imagecreatetruecolor($width, $height);

    $bg = imagecolorallocate($im, 14, 25, 40);
    $fg = imagecolorallocate($im, 232, 238, 247);
    $blue = imagecolorallocate($im, 43, 127, 255);
    imagefilledrectangle($im, 0, 0, $width, $height, $bg);

    for ($i = 0; $i < 5; $i++) {
        imageline($im, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $blue);
    }
    for ($i = 0; $i < 120; $i++) {
        imagesetpixel($im, random_int(0, $width - 1), random_int(0, $height - 1), $fg);
    }

    $x = 12;
    foreach (str_split($answer) as $char) {
        $y = random_int(20, 32);
        imagestring($im, 5, $x, $y, $char, $fg);
        $x += 31;
    }

    imagepng($im);
    imagedestroy($im);
}

/** 5x7 bitmap font: one string per glyph, rows separated by "|". */
function captcha_font(): array
{
    static $font = null;
    if ($font !== null) {
        return $font;
    }

    $glyphs = [
        'A' => '01110|10001|10001|11111|10001|10001|10001',
        'B' => '11110|10001|10001|11110|10001|10001|11110',
        'C' => '01110|10001|10000|10000|10000|10001|01110',
        'D' => '11110|10001|10001|10001|10001|10001|11110',
        'E' => '11111|10000|10000|11110|10000|10000|11111',
        'F' => '11111|10000|10000|11110|10000|10000|10000',
        'G' => '01110|10001|10000|10111|10001|10001|01111',
        'H' => '10001|10001|10001|11111|10001|10001|10001',
        'J' => '00111|00010|00010|00010|00010|10010|01100',
        'K' => '10001|10010|10100|11000|10100|10010|10001',
        'L' => '10000|10000|10000|10000|10000|10000|11111',
        'M' => '10001|11011|10101|10101|10001|10001|10001',
        'N' => '10001|11001|10101|10011|10001|10001|10001',
        'P' => '11110|10001|10001|11110|10000|10000|10000',
        'Q' => '01110|10001|10001|10001|10101|10010|01101',
        'R' => '11110|10001|10001|11110|10100|10010|10001',
        'S' => '01111|10000|10000|01110|00001|00001|11110',
        'T' => '11111|00100|00100|00100|00100|00100|00100',
        'U' => '10001|10001|10001|10001|10001|10001|01110',
        'V' => '10001|10001|10001|10001|10001|01010|00100',
        'W' => '10001|10001|10001|10101|10101|11011|10001',
        'X' => '10001|10001|01010|00100|01010|10001|10001',
        'Y' => '10001|10001|01010|00100|00100|00100|00100',
        'Z' => '11111|00001|00010|00100|01000|10000|11111',
        '2' => '01110|10001|00001|00110|01000|10000|11111',
        '3' => '11110|00001|00001|01110|00001|00001|11110',
        '4' => '00010|00110|01010|10010|11111|00010|00010',
        '5' => '11111|10000|11110|00001|00001|10001|01110',
        '6' => '00110|01000|10000|11110|10001|10001|01110',
        '7' => '11111|00001|00010|00100|01000|01000|01000',
        '8' => '01110|10001|10001|01110|10001|10001|01110',
        '9' => '01110|10001|10001|01111|00001|00010|01100',
    ];

    foreach ($glyphs as $char => $rows) {
        $glyphs[$char] = explode('|', $rows);
    }

    $font = $glyphs;
    return $font;
}

/** GD-free PNG writer (true-colour, filter 0, zlib-compressed scanlines). */
function captcha_image_png(string $answer): string
{
    $width = 200;
    $height = 60;
    $bg = 0x0E1928;
    $fg = 0xE8EEF7;
    $blue = 0x2B7FFF;

    $pixels = [];
    for ($y = 0; $y < $height; $y++) {
        $pixels[$y] = array_fill(0, $width, $bg);
    }

    $plot = static function (int $x, int $y, int $color) use (&$pixels, $width, $height): void {
        if ($x >= 0 && $x < $width && $y >= 0 && $y < $height) {
            $pixels[$y][$x] = $color;
        }
    };

    for ($i = 0; $i < 4; $i++) {
        $x1 = random_int(0, $width - 1);
        $y1 = random_int(0, $height - 1);
        $x2 = random_int(0, $width - 1);
        $y2 = random_int(0, $height - 1);
        $dx = abs($x2 - $x1);
        $dy = -abs($y2 - $y1);
        $sx = $x1 < $x2 ? 1 : -1;
        $sy = $y1 < $y2 ? 1 : -1;
        $err = $dx + $dy;
        while (true) {
            $plot($x1, $y1, $blue);
            if ($x1 === $x2 && $y1 === $y2) {
                break;
            }
            $e2 = 2 * $err;
            if ($e2 >= $dy) { $err += $dy; $x1 += $sx; }
            if ($e2 <= $dx) { $err += $dx; $y1 += $sy; }
        }
    }

    for ($i = 0; $i < 130; $i++) {
        $plot(random_int(0, $width - 1), random_int(0, $height - 1), $fg);
    }

    $font = captcha_font();
    $scale = 4;
    $x = 8;
    foreach (str_split($answer) as $char) {
        $glyph = $font[$char] ?? $font['X'];
        $top = random_int(12, 20);
        foreach ($glyph as $row => $bits) {
            for ($col = 0; $col < 5; $col++) {
                if ($bits[$col] !== '1') {
                    continue;
                }
                $px = $x + $col * $scale;
                $py = $top + $row * $scale;
                for ($oy = 0; $oy < $scale; $oy++) {
                    for ($ox = 0; $ox < $scale; $ox++) {
                        $plot($px + $ox, $py + $oy, $fg);
                    }
                }
            }
        }
        $x += 5 * $scale + random_int(4, 7);
    }

    $raw = '';
    for ($y = 0; $y < $height; $y++) {
        $raw .= "\x00";
        for ($x = 0; $x < $width; $x++) {
            $color = $pixels[$y][$x];
            $raw .= chr(($color >> 16) & 0xFF) . chr(($color >> 8) & 0xFF) . chr($color & 0xFF);
        }
    }

    $chunk = static function (string $type, string $data): string {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    };

    return "\x89PNG\r\n\x1a\n"
        . $chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
        . $chunk('IDAT', gzcompress($raw, 6))
        . $chunk('IEND', '');
}
