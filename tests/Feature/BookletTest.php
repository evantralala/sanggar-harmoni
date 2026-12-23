<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\Booklet;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookletTest extends TestCase
{
    use RefreshDatabase;

    private function event(): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        return Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);
    }

    private function login(): void
    {
        $user = User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('rahasia')]);
        $this->actingAs($user);
    }

    private function sections(array $over = []): array
    {
        $list = Booklet::defaults()['sections'];
        foreach ($list as &$s) {
            if (isset($over[$s['key']])) $s = array_merge($s, $over[$s['key']]);
        }
        return $list;
    }

    public function test_perlu_login(): void
    {
        $c = $this->event();
        $this->get(route('admin.booklet', $c))->assertRedirect();
        $this->get(route('admin.booklet.view', $c))->assertRedirect();
        $this->post(route('admin.booklet.save', $c), ['booklet' => '{}'])->assertRedirect(route('login'));
    }

    public function test_halaman_pengaturan_tampil(): void
    {
        $c = $this->event();
        $this->login();
        $this->get(route('admin.booklet', $c))->assertOk()
            ->assertSee('Maroon Malam')->assertSee('Kaca patri')->assertSee('A5 lipat')
            ->assertSee('Samakan dengan web')->assertDontSee('Kembali ikut web')
            ->assertSee(route('admin.booklet.preview', $c), false);
        $this->get(route('admin.edit', $c))->assertSee(route('admin.booklet', $c), false);
    }

    public function test_simpan_dan_normalisasi(): void
    {
        $c = $this->event();
        $this->login();
        $raw = [
            'template' => 'kaca',
            'size' => 'a4',
            'back' => false,
            'closing' => 'Sampai jumpa',
            'sections' => [
                ['key' => 'members', 'on' => true, 'title' => 'Suara Kami', 'view' => 'names'],
                ['key' => 'rules', 'on' => false],
                ['key' => 'palsu', 'on' => true],
            ],
        ];
        $this->post(route('admin.booklet.save', $c), ['booklet' => json_encode($raw)])->assertRedirect(route('admin.booklet', $c));

        $bk = Booklet::normalize($c->fresh()->booklet);
        $this->assertSame('kaca', $bk['template']);
        $this->assertSame('a4', $bk['size']);
        $this->assertFalse($bk['back']);
        $this->assertSame('members', $bk['sections'][0]['key']);
        $this->assertSame('names', $bk['sections'][0]['view']);
        $this->assertFalse($bk['sections'][1]['on']);
        $this->assertCount(count(Booklet::SECTIONS), $bk['sections']);
        $this->assertNotContains('palsu', array_column($bk['sections'], 'key'));
    }

    public function test_nilai_aneh_kembali_ke_bawaan(): void
    {
        $bk = Booklet::normalize(['template' => 'x', 'size' => 'b5', 'sections' => 'rusak']);
        $this->assertSame('maroon', $bk['template']);
        $this->assertSame('a5', $bk['size']);
        $this->assertFalse(collect($bk['sections'])->firstWhere('key', 'welcome')['on']);
    }

    public function test_semua_template_dan_ukuran_tampil_tanpa_lirik(): void
    {
        $c = $this->event();
        $this->login();
        foreach (array_keys(Booklet::TEMPLATES) as $tpl) {
            foreach (array_keys(Booklet::SIZES) as $size) {
                $c->booklet = ['template' => $tpl, 'size' => $size];
                $c->save();
                $this->get(route('admin.booklet.view', $c))->assertOk()
                    ->assertSee('tpl-' . $tpl . ' size-' . $size, false)
                    ->assertSee('Ponsel dalam mode senyap')
                    ->assertSee('Clara Anindita')
                    ->assertDontSee('saith your God')
                    ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            }
        }
    }

    public function test_bagian_mati_judul_sendiri_dan_sambutan(): void
    {
        $c = $this->event();
        $this->login();
        $raw = [
            'cover' => false,
            'closing' => 'Terima kasih sudah datang',
            'welcome' => ['text' => "Selamat datang di konser kami.\n\nSelamat menikmati.", 'name' => 'Budi', 'role' => 'Ketua panitia'],
            'sections' => $this->sections([
                'welcome' => ['on' => true],
                'rules' => ['on' => false],
                'members' => ['title' => 'Suara Malam Ini', 'eyebrow' => 'Kenalan dulu', 'view' => 'names'],
                'accompanists' => ['view' => 'names'],
            ]),
        ];
        $html = $this->post(route('admin.booklet.preview', $c), ['booklet' => json_encode($raw)])->assertOk()
            ->assertDontSee('Ponsel dalam mode senyap')
            ->assertSee('Selamat datang di konser kami.')
            ->assertSee('Ketua panitia')
            ->assertSee('Suara Malam <em>Ini</em>', false)
            ->assertSee('Kenalan dulu')
            ->assertSee('Terima kasih sudah datang')
            ->assertDontSee('class="pg cover', false)
            ->assertDontSee('class="blk faces"', false)
            ->getContent();
        $this->assertTrue(strpos($html, 'Selamat datang di konser kami.') < strpos($html, 'Suara Malam'));
        $this->assertNull($c->fresh()->booklet);
    }

    public function test_tampilan_foto_untuk_anggota(): void
    {
        $c = $this->event();
        $this->login();
        $c->booklet = ['sections' => $this->sections(['members' => ['view' => 'photos']])];
        $c->save();
        $this->get(route('admin.booklet.view', $c))->assertSee('class="blk faces"', false);
    }

    public function test_teks_terjemahan_ada(): void
    {
        $en = json_decode(file_get_contents(base_path('lang/en.json')), true);
        foreach (['Booklet', 'Maroon Malam', 'Kaca patri', 'A5 lipat', 'Sambutan', 'Bagian dan urutan', 'Lihat dan unduh PDF', 'Kalimat penutup', 'Dengan foto', 'Nama saja', 'Booklet disimpan.'] as $k) {
            $this->assertArrayHasKey($k, $en, $k);
        }
    }

    public function test_sesi_program_berikutnya_di_halaman_baru(): void
    {
        $c = $this->event();
        $this->login();
        $sessions = collect($c->content()['program'])->filter(fn ($b) => ($b['type'] ?? '') !== 'intermission')->count();
        $html = $this->get(route('admin.booklet.view', $c))->assertOk()->getContent();
        $this->assertSame($sessions - 1, substr_count($html, 'data-cont'));
        $this->assertGreaterThan(1, $sessions);
    }

    public function test_edit_sendiri_dan_halaman_tambahan(): void
    {
        $c = $this->event();
        $this->login();
        $sections = $this->sections([
            'conductor' => ['mode' => 'own', 'newPage' => true, 'content' => [['name' => 'Nila Ernawati', 'role' => 'Pelatih', 'text' => "Paragraf satu.\n\nParagraf dua.", 'photo' => '/uploads/2026/12/nila.jpg', 'size' => 'none']]],
            'rules' => ['mode' => 'own', 'content' => [['title' => 'Datang lebih awal', 'text' => 'Pintu dibuka 18.00.']]],
            'songs' => ['mode' => 'own', 'content' => [['no' => '6', 'title' => 'Merry Christmas', 'tags' => '', 'ref' => '', 'note' => '']]],
        ]);
        $sections[] = ['key' => 'xabc', 'custom' => true, 'on' => true, 'eyebrow' => 'Dari kami', 'title' => 'Terima Kasih', 'text' => 'Terima kasih semua.', 'photo' => '/uploads/2026/12/foto.jpg', 'photoPos' => 'side'];
        $this->post(route('admin.booklet.save', $c), ['booklet' => json_encode(['sections' => $sections])])->assertRedirect();

        $html = $this->get(route('admin.booklet.view', $c))->assertOk()
            ->assertSee('Nila Ernawati')->assertSee('Pelatih')->assertSee('Paragraf dua.')
            ->assertDontSee('Stefanus Hadi Nugroho')
            ->assertSee('Datang lebih awal')->assertDontSee('Ponsel dalam mode senyap')
            ->assertSee('Merry Christmas')
            ->assertSee('Terima <em>Kasih</em>', false)->assertSee('free free-side', false)->assertSee('/uploads/2026/12/foto.jpg')
            ->assertDontSee('/uploads/2026/12/nila.jpg')
            ->getContent();
        $this->assertStringContainsString('data-break', $html);
        $this->get(route('admin.edit', $c))->assertOk();
    }

    public function test_normalisasi_isi_sendiri(): void
    {
        $bk = Booklet::normalize(['sections' => [
            ['key' => 'program', 'mode' => 'own', 'content' => ['x']],
            ['key' => 'about', 'mode' => 'own', 'content' => ['text' => str_repeat('a', 7000)]],
            ['key' => 'soloists', 'mode' => 'own', 'content' => [['name' => 'A', 'photo' => 'https://jahat.com/x.jpg', 'size' => 'raksasa']]],
            ['key' => 'x../jahat', 'custom' => true],
            ...array_map(fn ($n) => ['key' => 'x' . $n, 'custom' => true, 'photo' => '/uploads/../.env'], range(1, 12)),
        ]]);
        $s = collect($bk['sections'])->keyBy('key');
        $this->assertSame('web', $s['program']['mode']);
        $this->assertNull($s['program']['content']);
        $this->assertSame(6000, mb_strlen($s['about']['content']['text']));
        $this->assertSame('', $s['soloists']['content'][0]['photo']);
        $this->assertSame('auto', $s['soloists']['content'][0]['size']);
        $this->assertFalse($s->has('x../jahat'));
        $this->assertCount(Booklet::MAX_PAGES, $s->filter(fn ($x) => !empty($x['custom'])));
        $this->assertSame('', $s['x1']['photo']);
    }

    public function test_ikut_web_mengambil_isi_web(): void
    {
        $c = $this->event();
        $web = Booklet::fromWeb($c->content(), 'conductor');
        $this->assertNotEmpty($web);
        $this->assertArrayHasKey('text', $web[0]);
        $this->assertStringNotContainsString('<p>', $web[0]['text']);
    }

    public function test_ukuran_tetap_benar_walau_ada_foto_orang(): void
    {
        $c = $this->event();
        $this->login();
        $c->booklet = ['size' => 'a5', 'sections' => $this->sections([
            'conductor' => ['mode' => 'own', 'content' => [['name' => 'A', 'role' => '', 'text' => 'Teks.', 'photo' => '/uploads/x.jpg', 'size' => 'big']]],
        ])];
        $c->save();
        $this->get(route('admin.booklet.view', $c))->assertOk()
            ->assertSee('size: "a5"', false)->assertSee('size-a5', false);
    }
}
