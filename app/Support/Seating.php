<?php

namespace App\Support;

class Seating
{
    public const MAX_ROWS = 40;

    public const MAX_COLS = 60;

    public const MAX_CATEGORIES = 8;

    public const PALETTE = ['#d8b56a', '#9aa7b8', '#c2504a', '#5f9c78', '#7d6bb0', '#d98b4a', '#4f8fc0', '#b0708f'];

    public static function blank(): array
    {
        $rows = 8;
        $cols = 12;
        $cells = [];
        for ($r = 0; $r < $rows; $r++) {
            $cells[] = array_fill(0, $cols, $r < 2 ? 'vip' : 'reguler');
        }

        return self::normalize([
            'rows' => $rows,
            'cols' => $cols,
            'stage' => __('Panggung'),
            'categories' => [
                ['key' => 'vip', 'label' => 'VIP', 'color' => self::PALETTE[0]],
                ['key' => 'reguler', 'label' => __('Reguler'), 'color' => self::PALETTE[1]],
            ],
            'cells' => $cells,
        ]);
    }

    public static function normalize($layout): array
    {
        $layout = is_array($layout) ? $layout : [];
        $rows = max(1, min(self::MAX_ROWS, (int) ($layout['rows'] ?? 8)));
        $cols = max(1, min(self::MAX_COLS, (int) ($layout['cols'] ?? 12)));

        $categories = [];
        $used = [];
        foreach (array_slice(is_array($layout['categories'] ?? null) ? $layout['categories'] : [], 0, self::MAX_CATEGORIES) as $i => $cat) {
            if (!is_array($cat)) continue;
            $label = trim(mb_substr(strip_tags((string) ($cat['label'] ?? '')), 0, 40));
            if ($label === '') continue;
            $key = strtolower(preg_replace('/[^a-z0-9]+/i', '-', (string) ($cat['key'] ?? '')));
            $key = trim($key, '-');
            if ($key === '') $key = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $label)), '-') ?: 'kat';
            $key = substr($key, 0, 30);
            $base = $key;
            for ($n = 2; isset($used[$key]); $n++) {
                $key = $base . '-' . $n;
            }
            $used[$key] = true;
            $color = (string) ($cat['color'] ?? '');
            if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
                $color = self::PALETTE[count($categories) % count(self::PALETTE)];
            }
            $categories[] = ['key' => $key, 'label' => $label, 'color' => strtolower($color)];
        }
        if (!$categories) {
            $categories = [['key' => 'reguler', 'label' => __('Reguler'), 'color' => self::PALETTE[1]]];
            $used = ['reguler' => true];
        }

        $src = is_array($layout['cells'] ?? null) ? array_values($layout['cells']) : [];
        $cells = [];
        for ($r = 0; $r < $rows; $r++) {
            $row = is_array($src[$r] ?? null) ? array_values($src[$r]) : [];
            $line = [];
            for ($c = 0; $c < $cols; $c++) {
                $v = $row[$c] ?? '';
                $line[] = is_string($v) && isset($used[$v]) ? $v : '';
            }
            $cells[] = $line;
        }

        $stage = trim(mb_substr(strip_tags((string) ($layout['stage'] ?? 'Panggung')), 0, 40));

        return [
            'rows' => $rows,
            'cols' => $cols,
            'stage' => $stage,
            'categories' => $categories,
            'cells' => $cells,
        ];
    }

    public static function rowLabel(int $index): string
    {
        $label = '';
        $n = $index + 1;
        while ($n > 0) {
            $n--;
            $label = chr(65 + $n % 26) . $label;
            $n = intdiv($n, 26);
        }
        return $label;
    }

    public static function seats(array $layout): array
    {
        $seats = [];
        foreach ($layout['cells'] as $r => $row) {
            $num = 0;
            foreach ($row as $c => $cat) {
                if ($cat === '') continue;
                $num++;
                $id = self::rowLabel($r) . $num;
                $seats[$id] = ['id' => $id, 'row' => $r, 'col' => $c, 'category' => $cat];
            }
        }
        return $seats;
    }

    public static function grid(array $layout): array
    {
        $grid = [];
        foreach ($layout['cells'] as $r => $row) {
            $num = 0;
            $line = [];
            foreach ($row as $c => $cat) {
                if ($cat === '') {
                    $line[] = null;
                    continue;
                }
                $num++;
                $line[] = ['id' => self::rowLabel($r) . $num, 'category' => $cat];
            }
            $grid[] = ['label' => self::rowLabel($r), 'seats' => $line];
        }
        return $grid;
    }

    public static function countByCategory(array $layout): array
    {
        $count = array_fill_keys(array_column($layout['categories'], 'key'), 0);
        foreach ($layout['cells'] as $row) {
            foreach ($row as $cat) {
                if ($cat !== '' && isset($count[$cat])) $count[$cat]++;
            }
        }
        return $count;
    }

    public static function category(array $layout, string $key): ?array
    {
        foreach ($layout['categories'] as $cat) {
            if ($cat['key'] === $key) return $cat;
        }
        return null;
    }
}
