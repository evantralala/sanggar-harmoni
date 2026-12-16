<?php

namespace App\Support;

use App\Models\Concert;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Invitations
{
    public const MARKER = '[nama tamu]';

    public const MAX_NAMES = 300;

    public const OCCASIONS = [
        'natal' => 'Natal',
        'lebaran' => 'Lebaran',
        'paskah' => 'Paskah',
        'kemerdekaan' => 'Kemerdekaan',
        'anniversary' => 'Anniversary',
        'imlek' => 'Imlek',
        'umum' => 'Umum',
    ];

    private const TITLES = [
        'bapak', 'ibu', 'bpk', 'pak', 'bu', 'sdr', 'sdri', 'saudara', 'saudari', 'keluarga', 'kel', 'dan', 'beserta',
        'mr', 'mrs', 'ms', 'dr', 'drs', 'dra', 'ir', 'pdt', 'romo', 'rm', 'pastor', 'suster', 'sr', 'fr', 'frater',
        'yth', 'tn', 'ny', 'nn', 'family', 'and', 'kak', 'mas', 'mbak', 'om', 'tante', 'oma', 'opa', 'h', 'hj',
    ];

    private const BOTS = '/bot|crawl|spider|facebookexternalhit|whatsapp|telegram|slack|discord|preview|skype|linkedin|embedly|vkshare|pinterest/i';

    public static function defaults(): array
    {
        $p = fn (string ...$lines) => implode('', array_map(fn ($l) => '<p style="text-align: center;">' . $l . '</p>', $lines));
        $n = '<strong>' . self::MARKER . '</strong>';

        return [
            'natal-1' => [
                'occasion' => 'natal', 'name' => 'Natal Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dengan penuh sukacita, kami mengundang {$n} untuk hadir dan merayakan Natal bersama kami.", 'Kehadiran Bapak/Ibu/Saudara/i akan menjadi berkat dan kebahagiaan bagi kami.'),
                'closing' => "Selamat Natal,\nTuhan memberkati.", 'button' => 'Lihat acara',
            ],
            'lebaran-1' => [
                'occasion' => 'lebaran', 'name' => 'Lebaran Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Di hari yang fitri ini, dengan penuh rasa syukur kami mengundang {$n} untuk hadir dan bersilaturahmi bersama kami.", 'Mohon maaf lahir dan batin.'),
                'closing' => 'Selamat Hari Raya Idulfitri.', 'button' => 'Lihat acara',
            ],
            'paskah-1' => [
                'occasion' => 'paskah', 'name' => 'Paskah Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dalam sukacita kebangkitan Kristus, kami mengundang {$n} untuk hadir dan merayakan Paskah bersama kami.", 'Kiranya damai Paskah menyertai kita semua.'),
                'closing' => "Selamat Paskah,\nTuhan memberkati.", 'button' => 'Lihat acara',
            ],
            'kemerdekaan-1' => [
                'occasion' => 'kemerdekaan', 'name' => 'Kemerdekaan Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dalam semangat Hari Kemerdekaan Republik Indonesia, kami mengundang {$n} untuk hadir dan merayakannya bersama kami.", 'Mari rayakan kemerdekaan dengan penuh sukacita.'),
                'closing' => 'Dirgahayu Republik Indonesia.', 'button' => 'Lihat acara',
            ],
            'anniversary-1' => [
                'occasion' => 'anniversary', 'name' => 'Anniversary Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dengan penuh rasa terima kasih, kami mengundang {$n} untuk hadir dan merayakan hari jadi kami.", 'Terima kasih telah menjadi bagian dari perjalanan kami.'),
                'closing' => 'Sampai jumpa di hari bahagia kami.', 'button' => 'Lihat acara',
            ],
            'imlek-1' => [
                'occasion' => 'imlek', 'name' => 'Imlek Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Menyambut Tahun Baru Imlek, kami mengundang {$n} untuk hadir dan merayakannya bersama kami.", 'Semoga tahun yang baru membawa kesehatan, kebahagiaan, dan keberuntungan.'),
                'closing' => 'Gong Xi Fa Cai.', 'button' => 'Lihat acara',
            ],
            'umum-1' => [
                'occasion' => 'umum', 'name' => 'Umum', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dengan hormat, kami mengundang {$n} untuk hadir dalam acara kami.", 'Kehadiran Bapak/Ibu/Saudara/i sangat berarti bagi kami.'),
                'closing' => "Terima kasih,\nsampai jumpa.", 'button' => 'Lihat acara',
            ],
        ];
    }

    public static function syncDefaults(): void
    {
        $now = now();
        foreach (self::defaults() as $key => $t) {
            if (DB::table('invitation_templates')->where('key', $key)->exists()) continue;
            DB::table('invitation_templates')->insert($t + ['key' => $key, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public static function grouped(): array
    {
        $groups = [];
        foreach (self::OCCASIONS as $k => $label) $groups[$k] = ['label' => $label, 'items' => []];
        $order = array_flip(array_keys(self::defaults()));
        $all = InvitationTemplate::query()->get()->sortBy(fn ($t) => [$t->key !== null ? 0 : 1, $order[$t->key] ?? 0, mb_strtolower($t->name), $t->id])->values();
        foreach ($all as $t) {
            $groups[isset($groups[$t->occasion]) ? $t->occasion : 'umum']['items'][] = $t;
        }
        return array_filter($groups, fn ($g) => $g['items']);
    }

    public static function templateFor(Concert $concert): ?InvitationTemplate
    {
        $t = $concert->invitation_template_id ? InvitationTemplate::query()->find($concert->invitation_template_id) : null;
        return $t ?? InvitationTemplate::query()->where('key', 'umum-1')->first() ?? InvitationTemplate::query()->orderBy('id')->first();
    }

    public static function render(?InvitationTemplate $t, string $name): array
    {
        $plain = fn (string $s) => str_replace(self::MARKER, $name, $s);
        $body = RichText::clean($t?->body ?? '', 20000);

        return [
            'greeting' => $plain($t?->greeting ?? ''),
            'title' => $plain($t?->title ?? ''),
            'body' => str_replace(e(self::MARKER), e($name), $body),
            'closing' => $plain($t?->closing ?? ''),
            'button' => $t?->button ?: __('Lihat acara'),
        ];
    }

    public static function cleanName($name): string
    {
        return trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) $name)), 0, 120));
    }

    public static function splitNames($input): array
    {
        $names = [];
        foreach ((array) $input as $chunk) {
            foreach (preg_split('/\r\n|\r|\n/', (string) $chunk) as $line) {
                $n = self::cleanName(preg_replace('/^\s*(?:\d+[.)]|[-*•])\s+/u', '', $line));
                if ($n !== '') $names[] = $n;
            }
        }
        return $names;
    }

    public static function slugFor(string $name): string
    {
        $words = array_values(array_filter(explode('-', Str::slug($name)), fn ($w) => $w !== ''));
        $core = array_values(array_filter($words, fn ($w) => !in_array($w, self::TITLES, true)));
        $base = implode('-', $core ?: $words) ?: 'tamu';
        $base = trim(mb_substr($base, 0, 60), '-') ?: 'tamu';

        $slug = $base;
        $i = 2;
        while (Invitation::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public static function isBot(?string $agent): bool
    {
        return $agent === null || $agent === '' || (bool) preg_match(self::BOTS, $agent);
    }

    public static function whatsapp(Invitation $guest, array $view, string $event): string
    {
        $text = trim($view['greeting'] . ' ' . $guest->name) . "\n\n" . trim($view['title'] . ' ' . $event) . "\n" . $guest->url();
        return 'https://wa.me/?text=' . rawurlencode($text);
    }
}
