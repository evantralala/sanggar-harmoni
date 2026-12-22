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
        foreach (is_array($in['sections'] ?? null) ? $in['sections'] : [] as $s) {
            $key = is_array($s) ? ($s['key'] ?? '') : '';
            if (!$base->has($key) || isset($out[$key])) continue;
            $out[$key] = [
                'key' => $key,
                'on' => array_key_exists('on', $s) ? filter_var($s['on'], FILTER_VALIDATE_BOOLEAN) : $base[$key]['on'],
                'eyebrow' => $str($s['eyebrow'] ?? '', 60),
                'title' => $str($s['title'] ?? '', 80),
                'view' => in_array($s['view'] ?? '', ['photos', 'names'], true) ? $s['view'] : $base[$key]['view'],
            ];
        }
        foreach ($base as $key => $s) {
            if (!isset($out[$key])) $out[$key] = $s;
        }
        $d['sections'] = array_values($out);

        return $d;
    }

    public static function fontsUrl(string $template): ?string
    {
        return isset(self::FONTS[$template]) ? 'https://fonts.googleapis.com/css2?' . self::FONTS[$template] . '&display=swap' : null;
    }
}
