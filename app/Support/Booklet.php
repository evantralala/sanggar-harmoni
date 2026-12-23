<?php

namespace App\Support;

class Booklet
{
    public const TEMPLATES = [
        'maroon' => 'Maroon Malam',
        'majalah' => 'Majalah',
        'partitur' => 'Partitur',
        'scrapbook' => 'Scrapbook',
        'kaca' => 'Kaca patri',
        'modern' => 'Modern',
        'tema' => 'Ikut tema',
    ];

    public const SIZES = [
        'a5' => 'A5 lipat',
        'a4' => 'A4',
        'digital' => 'Digital',
    ];

    public const SECTIONS = [
        'welcome' => 'Sambutan',
        'rules' => 'Tata Tertib',
        'program' => 'Susunan Acara',
        'about' => 'Tentang Konser',
        'songs' => 'Lagu & Makna',
        'composer' => 'Komposer',
        'choir' => 'Tentang Kami',
        'conductor' => 'Konduktor',
        'soloists' => 'Para Solois',
        'members' => 'Anggota Choir',
        'accompanists' => 'Para Pengiring',
        'officials' => 'Tim Official',
    ];

    public const PEOPLE = ['members', 'accompanists', 'officials'];

    public const EDITABLE = ['rules', 'about', 'songs', 'composer', 'choir', 'conductor', 'soloists'];

    public const PERSONS = ['composer', 'choir', 'conductor', 'soloists'];

    public const MAX_PAGES = 10;

    private const FONTS = [
        'maroon' => 'family=Playfair+Display:ital,wght@0,400;0,600;1,400&family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@500;600',
        'majalah' => 'family=Playfair+Display:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@400;500;600&family=Anton',
        'partitur' => 'family=Cinzel:wght@400;600&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@500;600',
        'scrapbook' => 'family=Great+Vibes&family=Caveat:wght@400;600&family=EB+Garamond:ital,wght@0,400;0,600;1,400&family=Montserrat:wght@500;600',
        'kaca' => 'family=Cinzel:wght@400;600&family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=EB+Garamond:ital,wght@0,400;0,600;1,400',
        'modern' => 'family=Anton&family=Montserrat:ital,wght@0,400;0,500;0,600;0,700;1,400',
    ];

    public static function defaults(): array
    {
        $sections = [];
        foreach (array_keys(self::SECTIONS) as $key) {
            $sections[] = [
                'key' => $key,
                'on' => $key !== 'welcome',
                'eyebrow' => '',
                'title' => '',
                'view' => $key === 'officials' ? 'names' : 'photos',
                'newPage' => false,
                'mode' => 'web',
                'content' => null,
            ];
        }

        return [
            'template' => 'maroon',
            'size' => 'a5',
            'cover' => true,
            'back' => true,
            'closing' => '',
            'welcome' => ['text' => '', 'name' => '', 'role' => ''],
            'sections' => $sections,
        ];
    }

    public static function normalize($in): array
    {
        $in = is_array($in) ? $in : [];
        $d = self::defaults();
        $str = fn ($v, int $max) => mb_substr(trim(is_string($v) ? $v : ''), 0, $max);

        if (isset(self::TEMPLATES[$in['template'] ?? ''])) $d['template'] = $in['template'];
        if (isset(self::SIZES[$in['size'] ?? ''])) $d['size'] = $in['size'];
        foreach (['cover', 'back'] as $k) {
            if (array_key_exists($k, $in)) $d[$k] = filter_var($in[$k], FILTER_VALIDATE_BOOLEAN);
        }
        $d['closing'] = $str($in['closing'] ?? '', 200);
        $w = is_array($in['welcome'] ?? null) ? $in['welcome'] : [];
        $d['welcome'] = [
            'text' => mb_substr(trim(str_replace("\r", '', is_string($w['text'] ?? null) ? $w['text'] : '')), 0, 3000),
            'name' => $str($w['name'] ?? '', 80),
            'role' => $str($w['role'] ?? '', 80),
        ];

        $base = collect($d['sections'])->keyBy('key');
        $out = [];
        $pages = 0;
        foreach (is_array($in['sections'] ?? null) ? $in['sections'] : [] as $s) {
            if (!is_array($s)) continue;
            $key = is_string($s['key'] ?? null) ? $s['key'] : '';
            $on = fn ($def) => array_key_exists('on', $s) ? filter_var($s['on'], FILTER_VALIDATE_BOOLEAN) : $def;
            $newPage = filter_var($s['newPage'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (preg_match('/^x[a-z0-9]{1,12}$/', $key) && !isset($out[$key]) && $pages < self::MAX_PAGES) {
                $pages++;
                $out[$key] = [
                    'key' => $key,
                    'custom' => true,
                    'on' => $on(true),
                    'eyebrow' => $str($s['eyebrow'] ?? '', 60),
                    'title' => $str($s['title'] ?? '', 80),
                    'text' => self::text($s['text'] ?? '', 4000),
                    'photo' => self::photo($s['photo'] ?? ''),
                    'photoPos' => in_array($s['photoPos'] ?? '', ['top', 'side', 'bottom'], true) ? $s['photoPos'] : 'top',
                    'newPage' => array_key_exists('newPage', $s) ? $newPage : true,
                ];
                continue;
            }
            if (!$base->has($key) || isset($out[$key])) continue;
            $mode = in_array($key, self::EDITABLE, true) && ($s['mode'] ?? '') === 'own' ? 'own' : 'web';
            $out[$key] = [
                'key' => $key,
                'on' => $on($base[$key]['on']),
                'eyebrow' => $str($s['eyebrow'] ?? '', 60),
                'title' => $str($s['title'] ?? '', 80),
                'view' => in_array($s['view'] ?? '', ['photos', 'names'], true) ? $s['view'] : $base[$key]['view'],
                'newPage' => $newPage,
                'mode' => $mode,
                'content' => $mode === 'own' ? self::content($key, $s['content'] ?? null) : null,
            ];
        }
        foreach ($base as $key => $s) {
            if (!isset($out[$key])) $out[$key] = $s;
        }
        $d['sections'] = array_values($out);

        return $d;
    }

    public static function content(string $key, $in): array
    {
        $list = is_array($in) ? array_values(array_filter($in, 'is_array')) : [];
        $str = fn ($v, int $max) => mb_substr(trim(is_string($v) ? $v : ''), 0, $max);
        if ($key === 'about') {
            return ['text' => self::text(is_array($in) ? ($in['text'] ?? '') : '', 6000)];
        }
        if ($key === 'rules') {
            return array_slice(array_map(fn ($r) => ['title' => $str($r['title'] ?? '', 120), 'text' => self::text($r['text'] ?? '', 600)], $list), 0, 30);
        }
        if ($key === 'songs') {
            return array_slice(array_map(fn ($r) => [
                'no' => $str($r['no'] ?? '', 6), 'title' => $str($r['title'] ?? '', 160), 'tags' => $str($r['tags'] ?? '', 120),
                'ref' => $str($r['ref'] ?? '', 120), 'note' => self::text($r['note'] ?? '', 1200),
            ], $list), 0, 60);
        }
        return array_slice(array_map(fn ($r) => [
            'name' => $str($r['name'] ?? '', 120), 'role' => $str($r['role'] ?? '', 120), 'text' => self::text($r['text'] ?? '', 4000),
            'photo' => self::photo($r['photo'] ?? ''), 'size' => in_array($r['size'] ?? '', ['auto', 'big', 'small', 'none'], true) ? $r['size'] : 'auto',
        ], $list), 0, 20);
    }

    public static function fromWeb(array $d, string $key)
    {
        $plain = fn ($html) => trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $paras = function ($html) use ($plain) {
            $parts = preg_split('/<\/p>/i', (string) $html);
            $out = array_values(array_filter(array_map(fn ($p) => preg_replace('/[ \t]+/u', ' ', $plain($p)), $parts), fn ($p) => $p !== ''));
            return implode("\n\n", $out);
        };
        if ($key === 'about') return ['text' => $paras($d['about']['body'] ?? '')];
        if ($key === 'rules') return array_map(fn ($r) => ['title' => $r['title'] ?? '', 'text' => $paras($r['text'] ?? '')], $d['houseRules'] ?? []);
        if ($key === 'songs') {
            return collect($d['program'] ?? [])->flatMap(fn ($b) => collect($b['items'] ?? [])->filter(fn ($i) => !empty($i['song']['show'])))
                ->map(fn ($i) => [
                    'no' => (string) ($i['no'] ?? ''), 'title' => $i['title'] ?? '',
                    'tags' => implode(', ', array_filter([$i['song']['type'] ?? '', $i['song']['voice'] ?? ''])),
                    'ref' => $i['song']['scripture'] ?? '', 'note' => $paras($i['song']['notes'] ?? ''),
                ])->values()->all();
        }
        $list = match ($key) {
            'composer' => $d['composers'] ?? [],
            'conductor' => $d['conductors'] ?? [],
            'soloists' => $d['soloists'] ?? [],
            'choir' => trim($d['choir']['name'] ?? '') !== '' ? [$d['choir']] : [],
            default => [],
        };
        return array_map(fn ($p) => [
            'name' => $p['name'] ?? '', 'role' => trim(($p['role'] ?? '') . (!empty($p['years']) ? ' ' . $p['years'] : '')),
            'text' => $paras($p['bio'] ?? ''), 'photo' => $p['photo'] ?? '', 'size' => 'auto',
        ], $list);
    }

    public static function source(array $d, array $section)
    {
        return ($section['mode'] ?? 'web') === 'own' && is_array($section['content'] ?? null) ? $section['content'] : self::fromWeb($d, $section['key']);
    }

    public static function paragraphs(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/u', str_replace("\r", '', $text))), fn ($p) => $p !== ''));
    }

    private static function text($v, int $max): string
    {
        return mb_substr(trim(str_replace("\r", '', is_string($v) ? $v : '')), 0, $max);
    }

    private static function photo($v): string
    {
        $v = is_string($v) ? trim($v) : '';
        return preg_match('~^/(uploads|assets)/[A-Za-z0-9/_.\-]+$~', $v) && !str_contains($v, '..') ? $v : '';
    }

    public static function fontsUrl(string $template): ?string
    {
        return isset(self::FONTS[$template]) ? 'https://fonts.googleapis.com/css2?' . self::FONTS[$template] . '&display=swap' : null;
    }
}
