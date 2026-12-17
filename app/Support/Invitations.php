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

    public const RSVP_MAX = 10;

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
            'natal-2' => [
                'occasion' => 'natal', 'name' => 'Natal Hangat', 'greeting' => 'Untuk', 'title' => 'Undangan Natal',
                'body' => $p("Natal selalu lebih indah bila dirayakan bersama. Karena itu, kami ingin mengajak {$n} untuk hadir dan berbagi sukacita di malam yang istimewa ini.", "Sampai jumpa di perayaan Natal!"),
                'closing' => "Salam hangat dan selamat Natal.", 'button' => 'Lihat acara',
            ],
            'natal-3' => [
                'occasion' => 'natal', 'name' => 'Natal Singkat', 'greeting' => 'Halo', 'title' => 'Kamu diundang!',
                'body' => $p("{$n}, kami tunggu kehadiranmu di perayaan Natal kami."),
                'closing' => "Selamat Natal!", 'button' => 'Lihat acara',
            ],
            'natal-4' => [
                'occasion' => 'natal', 'name' => 'Natal Rohani', 'greeting' => 'Kepada yang terkasih', 'title' => 'Undangan Natal',
                'body' => $p("<em>\"Hari ini telah lahir bagimu Juruselamat, yaitu Kristus, Tuhan.\"</em> (Lukas 2:11)", "Dalam terang kelahiran-Nya, kami mengundang {$n} untuk bersama memuji dan bersyukur dalam perayaan Natal."),
                'closing' => "Damai Natal menyertai kita.\nTuhan memberkati.", 'button' => 'Lihat acara',
            ],
            'lebaran-1' => [
                'occasion' => 'lebaran', 'name' => 'Lebaran Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Di hari yang fitri ini, dengan penuh rasa syukur kami mengundang {$n} untuk hadir dan bersilaturahmi bersama kami.", 'Mohon maaf lahir dan batin.'),
                'closing' => 'Selamat Hari Raya Idulfitri.', 'button' => 'Lihat acara',
            ],
            'lebaran-2' => [
                'occasion' => 'lebaran', 'name' => 'Lebaran Hangat', 'greeting' => 'Untuk', 'title' => 'Undangan Halalbihalal',
                'body' => $p("Lebaran terasa lengkap bila kita bisa berkumpul kembali. Kami mengundang {$n} untuk hadir, bersilaturahmi, dan saling memaafkan bersama kami."),
                'closing' => "Mohon maaf lahir dan batin.", 'button' => 'Lihat acara',
            ],
            'lebaran-3' => [
                'occasion' => 'lebaran', 'name' => 'Lebaran Singkat', 'greeting' => 'Halo', 'title' => 'Yuk, halalbihalal!',
                'body' => $p("{$n}, kami tunggu kehadiranmu untuk merayakan Lebaran bersama."),
                'closing' => "Minal aidin wal faizin.", 'button' => 'Lihat acara',
            ],
            'lebaran-4' => [
                'occasion' => 'lebaran', 'name' => 'Lebaran Syahdu', 'greeting' => 'Assalamu\'alaikum', 'title' => 'Undangan',
                'body' => $p("Setelah sebulan menempa diri di bulan Ramadan, izinkan kami merajut kembali tali silaturahmi. Dengan penuh syukur, kami mengundang {$n} untuk hadir di acara halalbihalal kami.", "<em>Taqabbalallahu minna wa minkum.</em>"),
                'closing' => "Wassalamu'alaikum.", 'button' => 'Lihat acara',
            ],
            'paskah-1' => [
                'occasion' => 'paskah', 'name' => 'Paskah Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dalam sukacita kebangkitan Kristus, kami mengundang {$n} untuk hadir dan merayakan Paskah bersama kami.", 'Kiranya damai Paskah menyertai kita semua.'),
                'closing' => "Selamat Paskah,\nTuhan memberkati.", 'button' => 'Lihat acara',
            ],
            'paskah-2' => [
                'occasion' => 'paskah', 'name' => 'Paskah Hangat', 'greeting' => 'Untuk', 'title' => 'Undangan Paskah',
                'body' => $p("Kabar sukacita Paskah ingin kami bagikan bersama orang-orang terkasih. Kami mengundang {$n} untuk hadir dan merayakan kebangkitan Kristus bersama kami."),
                'closing' => "Selamat Paskah, salam hangat.", 'button' => 'Lihat acara',
            ],
            'paskah-3' => [
                'occasion' => 'paskah', 'name' => 'Paskah Singkat', 'greeting' => 'Halo', 'title' => 'Kamu diundang!',
                'body' => $p("{$n}, mari rayakan Paskah bersama kami."),
                'closing' => "Selamat Paskah!", 'button' => 'Lihat acara',
            ],
            'paskah-4' => [
                'occasion' => 'paskah', 'name' => 'Paskah Rohani', 'greeting' => 'Kepada yang terkasih', 'title' => 'Undangan Paskah',
                'body' => $p("<em>\"Ia tidak ada di sini, sebab Ia telah bangkit, sama seperti yang telah dikatakan-Nya.\"</em> (Matius 28:6)", "Dalam sukacita kebangkitan-Nya, kami mengundang {$n} untuk bersama memuji dan bersyukur dalam perayaan Paskah."),
                'closing' => "Kristus telah bangkit.\nTuhan memberkati.", 'button' => 'Lihat acara',
            ],
            'kemerdekaan-1' => [
                'occasion' => 'kemerdekaan', 'name' => 'Kemerdekaan Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dalam semangat Hari Kemerdekaan Republik Indonesia, kami mengundang {$n} untuk hadir dan merayakannya bersama kami.", 'Mari rayakan kemerdekaan dengan penuh sukacita.'),
                'closing' => 'Dirgahayu Republik Indonesia.', 'button' => 'Lihat acara',
            ],
            'kemerdekaan-2' => [
                'occasion' => 'kemerdekaan', 'name' => 'Kemerdekaan Semangat', 'greeting' => 'Untuk', 'title' => 'Undangan 17 Agustus',
                'body' => $p("Merah putih berkibar, semangat kita menyala! Kami mengundang {$n} untuk ikut memeriahkan perayaan Hari Kemerdekaan bersama kami."),
                'closing' => "Merdeka!", 'button' => 'Lihat acara',
            ],
            'kemerdekaan-3' => [
                'occasion' => 'kemerdekaan', 'name' => 'Kemerdekaan Singkat', 'greeting' => 'Halo', 'title' => 'Ayo rayakan!',
                'body' => $p("{$n}, kami tunggu di perayaan 17-an kami."),
                'closing' => "Dirgahayu Indonesia!", 'button' => 'Lihat acara',
            ],
            'kemerdekaan-4' => [
                'occasion' => 'kemerdekaan', 'name' => 'Kemerdekaan Khidmat', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Kemerdekaan adalah hadiah dari mereka yang berjuang tanpa pamrih. Untuk mengenang dan mensyukurinya, kami mengundang {$n} hadir dalam perayaan Hari Kemerdekaan Republik Indonesia.", "Mari isi kemerdekaan dengan karya dan kebersamaan."),
                'closing' => "Dirgahayu Republik Indonesia.", 'button' => 'Lihat acara',
            ],
            'anniversary-1' => [
                'occasion' => 'anniversary', 'name' => 'Anniversary Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Dengan penuh rasa terima kasih, kami mengundang {$n} untuk hadir dan merayakan hari jadi kami.", 'Terima kasih telah menjadi bagian dari perjalanan kami.'),
                'closing' => 'Sampai jumpa di hari bahagia kami.', 'button' => 'Lihat acara',
            ],
            'anniversary-2' => [
                'occasion' => 'anniversary', 'name' => 'Anniversary Hangat', 'greeting' => 'Untuk', 'title' => 'Undangan Anniversary',
                'body' => $p("Perjalanan kami tidak akan sejauh ini tanpa orang-orang baik di sekitar kami, termasuk {$n}. Datang dan rayakan hari jadi kami bersama, ya!"),
                'closing' => "Terima kasih sudah tumbuh bersama kami.", 'button' => 'Lihat acara',
            ],
            'anniversary-3' => [
                'occasion' => 'anniversary', 'name' => 'Anniversary Singkat', 'greeting' => 'Halo', 'title' => 'Kamu diundang!',
                'body' => $p("{$n}, kami tunggu di perayaan hari jadi kami."),
                'closing' => "Sampai jumpa!", 'button' => 'Lihat acara',
            ],
            'anniversary-4' => [
                'occasion' => 'anniversary', 'name' => 'Anniversary Sakura', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Seperti bunga sakura yang mekar setiap musim semi, kami bersyukur bisa terus tumbuh bersama. Dengan hormat, kami mengundang {$n} untuk merayakan hari jadi kami.", "Kehadiran Anda adalah hadiah terindah bagi kami."),
                'closing' => "Arigatou gozaimasu.", 'button' => 'Lihat acara',
            ],
            'imlek-1' => [
                'occasion' => 'imlek', 'name' => 'Imlek Resmi', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Menyambut Tahun Baru Imlek, kami mengundang {$n} untuk hadir dan merayakannya bersama kami.", 'Semoga tahun yang baru membawa kesehatan, kebahagiaan, dan keberuntungan.'),
                'closing' => 'Gong Xi Fa Cai.', 'button' => 'Lihat acara',
            ],
            'imlek-2' => [
                'occasion' => 'imlek', 'name' => 'Imlek Hangat', 'greeting' => 'Untuk', 'title' => 'Undangan Imlek',
                'body' => $p("Tahun baru, harapan baru! Kami mengundang {$n} untuk berkumpul dan menyambut Tahun Baru Imlek bersama kami dengan penuh sukacita."),
                'closing' => "Xin Nian Kuai Le.", 'button' => 'Lihat acara',
            ],
            'imlek-3' => [
                'occasion' => 'imlek', 'name' => 'Imlek Singkat', 'greeting' => 'Halo', 'title' => 'Kamu diundang!',
                'body' => $p("{$n}, yuk rayakan Imlek bersama kami."),
                'closing' => "Gong Xi Fa Cai!", 'button' => 'Lihat acara',
            ],
            'imlek-4' => [
                'occasion' => 'imlek', 'name' => 'Imlek Puitis', 'greeting' => 'Kepada Yth.', 'title' => 'Undangan',
                'body' => $p("Saat bunga mei bermekaran dan lampion menyala, kami ingin berbagi berkah tahun yang baru. Dengan hormat, kami mengundang {$n} untuk hadir dalam perayaan Tahun Baru Imlek.", "Semoga rezeki melimpah dan kesehatan menyertai kita semua."),
                'closing' => "Gong Xi Fa Cai,\nWan Shi Ru Yi.", 'button' => 'Lihat acara',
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

    public static function settings(Concert $concert): array
    {
        $s = is_array($concert->invitation) ? $concert->invitation : [];
        $theme = is_string($s['theme'] ?? null) && isset(ConcertDefaults::THEME_PRESETS[$s['theme']]) ? $s['theme'] : null;
        $details = is_array($s['details'] ?? null) ? self::cleanDetails($s['details']) : null;

        $max = (int) ($s['rsvpMax'] ?? 2);

        return [
            'theme' => $theme,
            'details' => $details,
            'rundown' => self::cleanRundown($s['rundown'] ?? []),
            'rsvp' => (bool) ($s['rsvp'] ?? true),
            'rsvpMax' => max(1, min(self::RSVP_MAX, $max)),
        ];
    }

    public static function eventDetails(array $content): array
    {
        $m = $content['meta'];

        return self::cleanDetails([
            'title' => trim($m['title'] . ' ' . $m['titleAccent']),
            'subtitle' => $m['subtitle'],
            'date' => $m['date'],
            'time' => $m['time'],
            'venue' => $m['venue'],
            'address' => $m['venueAddress'],
            'mapsUrl' => $m['mapsUrl'],
        ]);
    }

    public static function cleanTemplate(array $t): array
    {
        $line = fn ($v, int $max) => trim(mb_substr(preg_replace('/[ \t]+/', ' ', strip_tags((string) $v)), 0, $max));

        return [
            'occasion' => isset(self::OCCASIONS[$t['occasion'] ?? '']) ? $t['occasion'] : 'umum',
            'name' => $line($t['name'] ?? '', 80),
            'greeting' => $line($t['greeting'] ?? '', 120),
            'title' => $line($t['title'] ?? '', 120),
            'body' => RichText::clean((string) ($t['body'] ?? ''), 20000),
            'closing' => trim(mb_substr(str_replace("\r\n", "\n", strip_tags((string) ($t['closing'] ?? ''))), 0, 300)),
            'button' => $line($t['button'] ?? '', 40),
        ];
    }

    public static function cleanDetails(array $d): array
    {
        $line = fn ($v, int $max) => trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) $v)), 0, $max));
        $url = $line($d['mapsUrl'] ?? '', 500);

        return [
            'title' => $line($d['title'] ?? '', 160),
            'subtitle' => $line($d['subtitle'] ?? '', 160),
            'date' => $line($d['date'] ?? '', 80),
            'time' => $line($d['time'] ?? '', 80),
            'venue' => $line($d['venue'] ?? '', 160),
            'address' => $line($d['address'] ?? '', 240),
            'mapsUrl' => preg_match('#^https?://#i', $url) ? $url : '',
        ];
    }

    public static function cleanRundown($rows): array
    {
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $r) {
            if (!is_array($r)) continue;
            $time = trim(mb_substr(strip_tags((string) ($r['time'] ?? '')), 0, 20));
            $text = trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($r['text'] ?? ''))), 0, 160));
            if ($time === '' && $text === '') continue;
            $out[] = ['time' => $time, 'text' => $text];
            if (count($out) >= 30) break;
        }
        return $out;
    }

    public static function theme(Concert $concert, array $content): array
    {
        $id = self::settings($concert)['theme'];
        return $id ? ConcertDefaults::normalizeTheme(ConcertDefaults::presetTheme($id)) : $content['theme'];
    }

    public static function excerpt(?InvitationTemplate $t, string $name, int $max = 140): string
    {
        $text = RichText::text(self::render($t, $name)['body']);
        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
    }

    public static function rsvpOpen(Concert $concert, array $content): bool
    {
        if (!self::settings($concert)['rsvp']) return false;
        $start = $content['meta']['startAt'] ?? '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $start)) return true;
        $end = \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', $start, config('app.timezone'))->endOfDay();
        return now()->lte($end);
    }

    public static function rsvpSummary(Concert $concert): array
    {
        $q = fn () => $concert->invitations();

        return [
            'yes' => $q()->where('rsvp', 'yes')->count(),
            'people' => (int) $q()->where('rsvp', 'yes')->sum('rsvp_count'),
            'no' => $q()->where('rsvp', 'no')->count(),
            'none' => $q()->whereNull('rsvp')->count(),
        ];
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
