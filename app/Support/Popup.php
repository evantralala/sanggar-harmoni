<?php

namespace App\Support;

use App\Models\Setting;

class Popup
{
    public const TEMPLATES = ['promo' => 'Promo', 'info' => 'Pengumuman', 'next' => 'Acara berikutnya'];

    public const SAMPLES = [
        'promo' => [
            'tag' => 'PROMO SPESIAL', 'big' => '20%', 'sub' => 'DISKON', 'title' => 'Makan malam', 'accent' => 'setelah konser',
            'text' => 'Tunjukkan e-tiket konser di kasir. Berlaku sampai 31 Desember 2026.', 'code' => 'KONSER20',
            'date' => '', 'time' => '', 'button' => 'Pesan sekarang',
        ],
        'info' => [
            'tag' => 'PENGUMUMAN', 'big' => '', 'sub' => '', 'title' => 'Info untuk', 'accent' => 'penonton',
            'text' => "Pintu dibuka pukul 18.00 WIB.\nParkir motor dan mobil tersedia di lokasi.\nTunjukkan e-tiket QR di pintu masuk.",
            'code' => '', 'date' => '', 'time' => '', 'button' => 'Mengerti',
        ],
        'next' => [
            'tag' => 'SEGERA HADIR', 'big' => '', 'sub' => '', 'title' => 'Konser', 'accent' => 'berikutnya',
            'text' => 'Simpan tanggalnya dan ajak keluarga. Tiket dibuka sebulan sebelum acara.', 'code' => '',
            'date' => 'Sabtu, 27 Maret 2027', 'time' => '19.00 WIB', 'button' => 'Lihat detail',
        ],
    ];

    public const FIELDS = ['tag' => 40, 'big' => 12, 'sub' => 30, 'title' => 60, 'accent' => 60, 'text' => 400, 'code' => 30, 'date' => 60, 'time' => 30, 'button' => 40];

    public static function defaults(): array
    {
        return ['enabled' => false, 'kind' => 'image', 'image' => '', 'link' => '', 'button' => '', 'template' => 'promo', 'fields' => self::SAMPLES];
    }

    public static function normalize($in): array
    {
        $d = self::defaults();
        $in = is_array($in) ? $in : [];
        $d['enabled'] = (bool) ($in['enabled'] ?? false);
        $d['kind'] = ($in['kind'] ?? 'image') === 'template' ? 'template' : 'image';
        $image = (string) ($in['image'] ?? '');
        $d['image'] = preg_match('#^/uploads/[A-Za-z0-9/_.-]+\.(jpe?g|png|webp|gif)$#', $image) ? $image : '';
        $d['link'] = self::link($in['link'] ?? '');
        $d['button'] = self::str($in['button'] ?? '', 40);
        $d['template'] = array_key_exists($in['template'] ?? '', self::TEMPLATES) ? $in['template'] : 'promo';
        foreach (self::TEMPLATES as $key => $label) {
            $src = is_array($in['fields'][$key] ?? null) ? $in['fields'][$key] : self::SAMPLES[$key];
            foreach (self::FIELDS as $f => $max) {
                $d['fields'][$key][$f] = self::str($src[$f] ?? '', $max, $f === 'text');
            }
        }
        return $d;
    }

    public static function get(): array
    {
        return self::normalize(Setting::get('popup', []));
    }

    public static function visible(array $p): bool
    {
        if (!$p['enabled']) return false;
        if ($p['kind'] === 'image') return $p['image'] !== '';
        $f = $p['fields'][$p['template']];
        return trim($f['title'] . $f['accent'] . $f['text'] . $f['big']) !== '';
    }

    public static function link($value): string
    {
        $v = trim((string) $value);
        if ($v === '') return '';
        if (!preg_match('#^https?://#i', $v)) $v = 'https://' . $v;
        return filter_var($v, FILTER_VALIDATE_URL) && mb_strlen($v) <= 500 ? $v : '';
    }

    private static function str($v, int $max, bool $multi = false): string
    {
        $v = strip_tags((string) $v);
        $v = $multi ? preg_replace("/\r\n?/", "\n", $v) : preg_replace('/\s+/u', ' ', $v);
        return trim(mb_substr($v, 0, $max));
    }
}
