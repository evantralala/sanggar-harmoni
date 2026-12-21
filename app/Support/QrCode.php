<?php

namespace App\Support;

class QrCode
{
    private const BLOCKS = [
        1 => [[1, 26, 16]],
        2 => [[1, 44, 28]],
        3 => [[1, 70, 44]],
        4 => [[2, 50, 32]],
        5 => [[2, 67, 43]],
        6 => [[4, 43, 27]],
        7 => [[4, 49, 31]],
        8 => [[2, 60, 38], [2, 61, 39]],
        9 => [[3, 58, 36], [2, 59, 37]],
        10 => [[4, 69, 43], [1, 70, 44]],
    ];

    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30],
        6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    private array $m = [];

    private array $fixed = [];

    private int $n = 0;

    public static function matrix(string $text): array
    {
        return (new self())->build($text);
    }

    public static function png(string $text, int $scale = 16, int $quiet = 4): string
    {
        $matrix = self::matrix($text);
        $size = (count($matrix) + $quiet * 2) * $scale;
        $img = imagecreate($size, $size);
        imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $on) {
                if (!$on) continue;
                $px = ($x + $quiet) * $scale;
                $py = ($y + $quiet) * $scale;
                imagefilledrectangle($img, $px, $py, $px + $scale - 1, $py + $scale - 1, $black);
            }
        }
        ob_start();
        imagepng($img);
        return (string) ob_get_clean();
    }

    public static function svg(string $text, string $dark = '#000000', string $light = '#ffffff', int $quiet = 4): string
    {
        $m = self::matrix($text);
        $n = count($m);
        $size = $n + $quiet * 2;
        $path = '';
        foreach ($m as $y => $row) {
            foreach ($row as $x => $on) {
                if ($on) {
                    $path .= 'M' . ($x + $quiet) . ' ' . ($y + $quiet) . 'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" shape-rendering="crispEdges">'
            . '<rect width="' . $size . '" height="' . $size . '" fill="' . $light . '"/>'
            . '<path d="' . $path . '" fill="' . $dark . '"/></svg>';
    }

    private function build(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $version = $this->pickVersion(count($bytes));
        $codewords = $this->codewords($bytes, $version);

        $this->n = 17 + 4 * $version;
        $this->m = array_fill(0, $this->n, array_fill(0, $this->n, false));
        $this->fixed = array_fill(0, $this->n, array_fill(0, $this->n, false));
        $this->drawPatterns($version);

        $base = $this->m;
        $best = null;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->m = $base;
            $this->placeData($codewords, $mask);
            $this->drawFormat($mask);
            $score = $this->penalty();
            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $this->m;
            }
        }

        return $best;
    }

    private function pickVersion(int $len): int
    {
        foreach (self::BLOCKS as $v => $groups) {
            $data = 0;
            foreach ($groups as [$count, , $d]) {
                $data += $count * $d;
            }
            if (4 + ($v < 10 ? 8 : 16) + $len * 8 <= $data * 8) {
                return $v;
            }
        }
        throw new \InvalidArgumentException('Teks terlalu panjang untuk QR code.');
    }

    private function codewords(array $bytes, int $version): array
    {
        $blocks = [];
        foreach (self::BLOCKS[$version] as [$count, $total, $data]) {
            for ($i = 0; $i < $count; $i++) {
                $blocks[] = [$total, $data];
            }
        }
        $capacity = array_sum(array_column($blocks, 1));

        $bits = [];
        $push = function (int $value, int $len) use (&$bits) {
            for ($i = $len - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };
        $push(4, 4);
        $push(count($bytes), $version < 10 ? 8 : 16);
        foreach ($bytes as $b) {
            $push($b, 8);
        }
        for ($i = 0; $i < 4 && count($bits) < $capacity * 8; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8) {
            $bits[] = 0;
        }
        $data = [];
        foreach (array_chunk($bits, 8) as $chunk) {
            $data[] = bindec(implode('', $chunk));
        }
        for ($pad = 0xEC; count($data) < $capacity; $pad = $pad === 0xEC ? 0x11 : 0xEC) {
            $data[] = $pad;
        }

        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        foreach ($blocks as [$total, $d]) {
            $chunk = array_slice($data, $offset, $d);
            $offset += $d;
            $dataBlocks[] = $chunk;
            $ecBlocks[] = $this->reedSolomon($chunk, $total - $d);
        }

        $out = [];
        $maxData = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($dataBlocks as $b) {
                if (isset($b[$i])) {
                    $out[] = $b[$i];
                }
            }
        }
        $ecLen = count($ecBlocks[0]);
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($ecBlocks as $b) {
                $out[] = $b[$i];
            }
        }

        return $out;
    }

    private function reedSolomon(array $data, int $ecLen): array
    {
        static $exp = null, $log = null;
        if ($exp === null) {
            $exp = array_fill(0, 512, 0);
            $log = array_fill(0, 256, 0);
            $x = 1;
            for ($i = 0; $i < 255; $i++) {
                $exp[$i] = $x;
                $log[$x] = $i;
                $x <<= 1;
                if ($x & 0x100) {
                    $x ^= 0x11D;
                }
            }
            for ($i = 255; $i < 512; $i++) {
                $exp[$i] = $exp[$i - 255];
            }
        }
        $mul = fn ($a, $b) => $a && $b ? $exp[$log[$a] + $log[$b]] : 0;

        $gen = [1];
        for ($i = 0; $i < $ecLen; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            foreach ($gen as $j => $c) {
                $next[$j] ^= $c;
                $next[$j + 1] ^= $mul($c, $exp[$i]);
            }
            $gen = $next;
        }

        $rem = array_fill(0, $ecLen, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            for ($j = 0; $j < $ecLen; $j++) {
                $rem[$j] ^= $mul($gen[$j + 1], $factor);
            }
        }

        return $rem;
    }

    private function set(int $x, int $y, bool $dark): void
    {
        $this->m[$y][$x] = $dark;
        $this->fixed[$y][$x] = true;
    }

    private function drawPatterns(int $version): void
    {
        $n = $this->n;
        foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$fx, $fy]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $x = $fx + $dx;
                    $y = $fy + $dy;
                    if ($x < 0 || $y < 0 || $x >= $n || $y >= $n) {
                        continue;
                    }
                    $inside = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6;
                    $ring = $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6;
                    $core = $dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4;
                    $this->set($x, $y, $inside && ($ring || $core));
                }
            }
        }

        for ($i = 8; $i < $n - 8; $i++) {
            $this->set($i, 6, $i % 2 === 0);
            $this->set(6, $i, $i % 2 === 0);
        }

        $pos = self::ALIGN[$version];
        $last = count($pos) - 1;
        foreach ($pos as $i => $cy) {
            foreach ($pos as $j => $cx) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->set(8, $n - 8, true);

        for ($i = 0; $i < 9; $i++) {
            if (!$this->fixed[8][$i]) $this->set($i, 8, false);
            if (!$this->fixed[$i][8]) $this->set(8, $i, false);
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($n - 1 - $i, 8, false);
            if (!$this->fixed[$n - 1 - $i][8]) $this->set(8, $n - 1 - $i, false);
        }

        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $n - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function placeData(array $codewords, int $mask): void
    {
        $n = $this->n;
        $bitIndex = 0;
        $total = count($codewords) * 8;
        $upward = true;
        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $n; $vert++) {
                $y = $upward ? $n - 1 - $vert : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if ($this->fixed[$y][$x]) {
                        continue;
                    }
                    $dark = false;
                    if ($bitIndex < $total) {
                        $dark = (($codewords[$bitIndex >> 3] >> (7 - ($bitIndex & 7))) & 1) === 1;
                        $bitIndex++;
                    }
                    if ($this->maskBit($mask, $x, $y)) {
                        $dark = !$dark;
                    }
                    $this->m[$y][$x] = $dark;
                }
            }
            $upward = !$upward;
        }
    }

    private function maskBit(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
            5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
            6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
            7 => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
        };
    }

    private function drawFormat(int $mask): void
    {
        $n = $this->n;
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn ($i) => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $this->m[$i][8] = $bit($i);
        }
        $this->m[7][8] = $bit(6);
        $this->m[8][8] = $bit(7);
        $this->m[8][7] = $bit(8);
        for ($i = 9; $i < 15; $i++) {
            $this->m[8][14 - $i] = $bit($i);
        }
        for ($i = 0; $i < 8; $i++) {
            $this->m[8][$n - 1 - $i] = $bit($i);
        }
        for ($i = 8; $i < 15; $i++) {
            $this->m[$n - 15 + $i][8] = $bit($i);
        }
        $this->m[$n - 8][8] = true;
    }

    private function penalty(): int
    {
        $n = $this->n;
        $m = $this->m;
        $score = 0;

        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $n; $a++) {
                $run = 1;
                $line = [];
                for ($b = 0; $b < $n; $b++) {
                    $line[] = $pass ? $m[$b][$a] : $m[$a][$b];
                }
                for ($b = 1; $b < $n; $b++) {
                    if ($line[$b] === $line[$b - 1]) {
                        $run++;
                    } else {
                        if ($run >= 5) $score += $run - 2;
                        $run = 1;
                    }
                }
                if ($run >= 5) $score += $run - 2;

                $str = implode('', array_map(fn ($v) => $v ? '1' : '0', $line));
                $score += 40 * (substr_count($str, '10111010000') + substr_count($str, '00001011101'));
            }
        }

        $darkCount = 0;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($m[$y][$x]) $darkCount++;
                if ($x < $n - 1 && $y < $n - 1) {
                    $c = $m[$y][$x];
                    if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                        $score += 3;
                    }
                }
            }
        }
        $score += intdiv(abs($darkCount * 20 - $n * $n * 10), $n * $n) * 10;

        return $score;
    }
}
