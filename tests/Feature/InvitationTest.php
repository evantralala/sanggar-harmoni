<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Invitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private const UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1';

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Admin',
            'username' => 'adminutama',
            'email' => 'admin@contoh.com',
            'password' => Hash::make('passwordlama'),
        ]);
    }

    private function event(bool $live = true): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['meta']['startAt'] = now()->addMonth()->format('Y-m-d') . 'T19:00';

        return Concert::query()->create([
            'name' => 'Konser',
            'data' => $data,
            'published_data' => $data,
            'is_live' => $live,
        ]);
    }

    private function form(Concert $concert, array $over = []): array
    {
        $concert = $concert->fresh();
        $t = Invitations::templateFor($concert);
        $set = Invitations::settings($concert);
        $base = [
            'template_id' => (string) $t->id,
            'tpl' => $t->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button']),
            'theme' => $set['theme'] ?? '',
            'details' => $set['details'] ?? Invitations::eventDetails($concert->publishedContent()),
            'rundown' => $set['rundown'],
            'rsvpMax' => $set['rsvpMax'],
            'names' => [''],
        ];
        if ($set['rsvp']) $base['rsvp'] = '1';
        return array_replace($base, $over);
    }

    private function save(Concert $concert, array $over = [])
    {
        return $this->post(route('admin.invitations.save', $concert), $this->form($concert, $over));
    }

    private function guest(Concert $concert, string $name): Invitation
    {
        return $concert->invitations()->create(['name' => $name, 'slug' => Invitations::slugFor($name)]);
    }

    public function test_template_bawaan_empat_per_acara_dan_umum(): void
    {
        $this->assertSame(25, InvitationTemplate::query()->whereNotNull('key')->count());
        $groups = Invitations::grouped();
        $this->assertSame(array_keys(Invitations::OCCASIONS), array_keys($groups));
        foreach (InvitationTemplate::all() as $t) {
            $this->assertStringContainsString(Invitations::MARKER, $t->body);
        }

        foreach (Invitations::grouped() as $occ => $g) {
            $this->assertCount($occ === 'umum' ? 1 : 4, $g['items'], $occ);
            $this->assertCount($occ === 'umum' ? 1 : 4, array_unique(array_map(fn ($t) => $t->name, $g['items'])));
        }

        Invitations::syncDefaults();
        $this->assertSame(25, InvitationTemplate::query()->count());
    }

    public function test_slug_dari_nama_tanpa_sapaan_dan_unik(): void
    {
        $concert = $this->event();

        $this->assertSame('dina-pratiwi', $this->guest($concert, 'Ibu Dina Pratiwi & Keluarga')->slug);
        $this->assertSame('dina-pratiwi-2', $this->guest($concert, 'Dina Pratiwi')->slug);
        $this->assertSame('dina-pratiwi-3', $this->guest($this->event(false), 'Bapak Dina Pratiwi')->slug);
        $this->assertSame('yohanes-hartono', $this->guest($concert, 'Keluarga Bapak Yohanes Hartono')->slug);
        $this->assertSame('keluarga', $this->guest($concert, 'Keluarga')->slug);
        $this->assertSame('tamu', $this->guest($concert, '&&&')->slug);
    }

    public function test_tambah_banyak_tamu_sekaligus_dan_tempel_daftar(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();

        $res = $this->save($concert, ['names' => ['Dina', "Evan\n2. Kevin\n\n- Maria  Santoso ", '']]);
        $res->assertRedirect(route('admin.invitations', $concert) . '#link-baru')->assertSessionHas('created');

        $this->assertSame(['Dina', 'Evan', 'Kevin', 'Maria Santoso'], $concert->invitations()->orderBy('id')->pluck('name')->all());
        $this->assertSame(['dina', 'evan', 'kevin', 'maria-santoso'], $concert->invitations()->orderBy('id')->pluck('slug')->all());

        $this->followRedirects($res)->assertOk()
            ->assertSee('4 link baru')
            ->assertSee('Salin semua')
            ->assertSee(route('invitations.show', 'maria-santoso'))
            ->assertSee('data-copy="Dina' . "\n" . route('invitations.show', 'dina'), false);

        $this->save($concert, ['names' => ['  ', '']])->assertRedirect(route('admin.invitations', $concert))->assertSessionMissing('created');
        $this->assertSame(4, $concert->invitations()->count());
    }

    public function test_halaman_admin_undangan_dan_ringkasan(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $this->guest($concert, 'Dina')->forceFill(['opens' => 3, 'opened_at' => now()])->save();
        $this->guest($concert, 'Evan');

        $this->get(route('admin.edit', $concert))->assertSee(route('admin.invitations', $concert));
        $this->get(route('admin.invitations', $concert))->assertOk()
            ->assertSee('Undangan')
            ->assertSee('Dibuka 3 kali')
            ->assertSee('Belum dibuka')
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('Natal Resmi')
            ->assertSee('Umum');

        $this->get(route('admin.invitations', ['concert' => $concert, 'q' => 'eva']))->assertSee('Evan')->assertDontSee('/u/dina');
    }

    public function test_ubah_hapus_dan_unduh_csv(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');
        $this->guest($concert, '=HYPERLINK("x")');

        $this->post(route('admin.invitations.update', $g), ['name' => 'Ibu Dina & Keluarga'])->assertRedirect();
        $this->assertSame('Ibu Dina & Keluarga', $g->fresh()->name);
        $this->assertSame('dina', $g->fresh()->slug);
        $this->post(route('admin.invitations.update', $g), ['name' => ' '])->assertSessionHasErrors('name');

        $csv = $this->get(route('admin.invitations.export', $concert))->assertOk()->streamedContent();
        $this->assertStringContainsString('Ibu Dina & Keluarga', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->post(route('admin.invitations.destroy', $g))->assertRedirect();
        $this->assertNull($g->fresh());
        $this->get(route('invitations.show', 'dina'))->assertNotFound();
    }

    public function test_halaman_tamu_menampilkan_nama_dan_isi_event(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Ibu Dina Pratiwi & Keluarga');
        $meta = $concert->publishedContent()['meta'];

        $res = $this->withHeader('User-Agent', self::UA)->get('/u/' . $g->slug);
        $res->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Kepada Yth.')
            ->assertSee('Ibu Dina Pratiwi &amp; Keluarga', false)
            ->assertSee('<strong>Ibu Dina Pratiwi &amp; Keluarga</strong>', false)
            ->assertDontSee(Invitations::MARKER)
            ->assertSee($meta['title'])
            ->assertSee($meta['date'])
            ->assertSee('Lihat acara')
            ->assertSee('href="' . route('home') . '"', false);
    }

    public function test_hitungan_dibuka_tidak_bertambah_untuk_admin_dan_bot(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');

        $this->withHeader('User-Agent', self::UA)->get('/u/dina')->assertOk();
        $this->withHeader('User-Agent', self::UA)->get('/u/dina')->assertOk();
        $this->assertSame(2, $g->fresh()->opens);
        $this->assertNotNull($g->fresh()->opened_at);

        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('/u/dina')->assertOk();
        $this->assertSame(2, $g->fresh()->opens);

        $this->actingAs($this->admin());
        $this->withHeader('User-Agent', self::UA)->get('/u/dina')->assertOk();
        $this->assertSame(2, $g->fresh()->opens);
    }

    public function test_slug_tidak_dikenal_404(): void
    {
        $this->get('/u/tidak-ada')->assertNotFound();
        $this->get('/u/Dina')->assertNotFound();
    }

    public function test_event_belum_tayang_tombol_disembunyikan(): void
    {
        $concert = $this->event(false);
        $this->guest($concert, 'Dina');

        $this->get('/u/dina')->assertOk()->assertSee('Dina')->assertDontSee('Lihat acara');

        $this->actingAs($this->admin());
        $this->get(route('admin.invitations', $concert))->assertSee('Event belum tayang, tombol di undangan disembunyikan.');
    }

    public function test_nama_tamu_di_escape_dan_isi_template_disaring(): void
    {
        $concert = $this->event();
        $t = InvitationTemplate::query()->create([
            'occasion' => 'umum', 'name' => 'Uji', 'greeting' => 'Halo [nama tamu]', 'title' => 'Undangan',
            'body' => '<p>Untuk <strong>[nama tamu]</strong></p><script>alert(1)</script><img src=x onerror=alert(2)>',
            'closing' => 'Salam', 'button' => 'Buka acara',
        ]);
        $concert->forceFill(['invitation_template_id' => $t->id])->save();
        $this->guest($concert, '<script>alert(3)</script>Budi');

        $res = $this->get('/u/scriptalert3scriptbudi');
        $res->assertOk()
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('onerror', false)
            ->assertSee('<strong>&lt;script&gt;alert(3)&lt;/script&gt;Budi</strong>', false)
            ->assertSee('Halo &lt;script&gt;alert(3)&lt;/script&gt;Budi', false)
            ->assertSee('Buka acara');
    }

    public function test_pilih_template_per_event(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $lebaran = InvitationTemplate::query()->where('key', 'lebaran-1')->firstOrFail();

        $this->assertSame('umum-1', Invitations::templateFor($concert)->key);
        $this->save($concert, ['template_id' => (string) $lebaran->id, 'tpl' => $lebaran->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button'])])->assertRedirect();
        $this->assertSame('lebaran-1', Invitations::templateFor($concert->fresh())->key);
        $this->save($concert, ['template_id' => '9999'])->assertSessionHasErrors('template_id');

        $this->guest($concert, 'Dina');
        $this->get('/u/dina')->assertSee('Mohon maaf lahir dan batin.');
    }

    public function test_kelola_template_langsung_di_halaman_undangan(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $natal = InvitationTemplate::query()->where('key', 'natal-1')->firstOrFail();
        $concert->forceFill(['invitation_template_id' => $natal->id])->save();
        $page = route('admin.invitations', $concert);

        $this->get($page)->assertOk()
            ->assertSee('Template undangan')->assertSee('+ Template Baru')->assertSee('+ Nama tamu')
            ->assertSee("pick('" . $natal->id . "')", false)->assertSee('class="mi"', false)
            ->assertSee('class="savebar"', false)->assertSee('Semua tersimpan')
            ->assertDontSee('Kelola')->assertDontSee('formaction', false);
        $this->assertSame(1, substr_count($this->get($page)->getContent(), '>' . 'Simpan</button>'));

        $this->save($concert, ['tpl' => [
            'occasion' => 'natal', 'name' => 'Natal Resmi', 'greeting' => 'Yth.', 'title' => 'Undangan Natal',
            'body' => '<p style="text-align: center;">Halo <strong>[nama tamu]</strong></p><script>x</script>', 'closing' => "Salam,\nPanitia", 'button' => 'Lihat',
        ]])->assertRedirect($page);
        $natal->refresh();
        $this->assertSame('Undangan Natal', $natal->title);
        $this->assertSame('<p style="text-align: center;">Halo <strong>[nama tamu]</strong></p>', $natal->body);
        $this->post(route('admin.invitation-templates.destroy', ['template' => $natal->id, 'event' => $concert->id]))->assertSessionHasErrors('template');
        $this->assertNotNull($natal->fresh());

        $this->save($concert, ['template_id' => 'new', 'tpl' => ['occasion' => 'imlek', 'name' => '', 'body' => '']])->assertSessionHasErrors('tpl.name');
        $this->save($concert, ['template_id' => 'new', 'tpl' => ['occasion' => 'ngawur', 'name' => 'X']])->assertSessionHasErrors('tpl.occasion');
        $this->save($concert, ['template_id' => 'new', 'tpl' => [
            'occasion' => 'imlek', 'name' => 'Imlek Keluarga', 'greeting' => 'Untuk', 'title' => 'Undangan', 'body' => 'Halo [nama tamu]', 'closing' => '', 'button' => '',
        ]])->assertRedirect($page);
        $own = InvitationTemplate::query()->where('name', 'Imlek Keluarga')->firstOrFail();
        $this->assertFalse($own->isDefault());
        $this->assertSame($own->id, $concert->fresh()->invitation_template_id);
        $this->assertCount(5, Invitations::grouped()['imlek']['items']);

        $this->get($page)->assertSee('Hapus template')->assertSee('"own":true', false);
        $this->post(route('admin.invitation-templates.destroy', ['template' => $own->id, 'event' => $concert->id]))->assertRedirect($page . '#template');
        $this->assertNull($own->fresh());
        $this->assertNull($concert->fresh()->invitation_template_id);
        $this->assertSame('umum-1', Invitations::templateFor($concert->fresh())->key);
    }

    public function test_tampilan_undangan_ikut_website_atau_tema_lain(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $this->guest($concert, 'Dina');
        $eventAccent = $concert->publishedContent()['theme']['accent'];

        $this->get(route('admin.invitations', $concert))->assertSee('Ikut website')->assertSee('Imlek Simpul');
        $this->get('/u/dina')->assertSee('--gold: ' . $eventAccent, false);

        $this->save($concert, ['theme' => 'imlek-simpul'])->assertRedirect(route('admin.invitations', $concert));
        $this->assertSame('imlek-simpul', Invitations::settings($concert->fresh())['theme']);
        $this->get('/u/dina')->assertSee('--gold: #b5242c', false);
        $this->get('/')->assertSee('--gold: ' . $eventAccent, false);

        $this->save($concert, ['theme' => 'ngawur'])->assertSessionHasErrors('theme');
        $this->save($concert, ['theme' => ''])->assertRedirect();
        $this->assertNull(Invitations::settings($concert->fresh())['theme']);
    }

    public function test_detail_acara_dan_rundown_bisa_diedit(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $this->guest($concert, 'Dina');
        $meta = $concert->publishedContent()['meta'];

        $this->get(route('admin.invitations', $concert))->assertSee('Detail acara')->assertSee($meta['venue'])->assertSee('+ Tambah rundown');

        $this->save($concert, [
            'details' => ['title' => 'Malam Natal Paroki', 'subtitle' => 'Ibadah dan konser', 'date' => 'Kamis, 24 Desember 2026', 'time' => '18.00 WIB',
                'venue' => 'Aula Santo Yusup', 'address' => 'Jl. Pemuda 10', 'mapsUrl' => 'https://maps.app.goo.gl/abc'],
            'rundown' => [['time' => '18.00', 'text' => 'Pintu dibuka'], ['time' => '', 'text' => ''], ['time' => '19.00', 'text' => '<b>Konser</b> sesi I']],
        ])->assertRedirect(route('admin.invitations', $concert));

        $s = Invitations::settings($concert->fresh());
        $this->assertSame('Aula Santo Yusup', $s['details']['venue']);
        $this->assertSame([['time' => '18.00', 'text' => 'Pintu dibuka'], ['time' => '19.00', 'text' => 'Konser sesi I']], $s['rundown']);

        $this->get('/u/dina')->assertOk()
            ->assertSee('Malam Natal Paroki')->assertSee('Ibadah dan konser')->assertSee('Kamis, 24 Desember 2026')->assertSee('18.00 WIB')
            ->assertSee('Aula Santo Yusup')->assertSee('Jl. Pemuda 10')->assertSee('href="https://maps.app.goo.gl/abc"', false)
            ->assertSee('Rundown')->assertSee('Pintu dibuka')->assertSee('Konser sesi I')
            ->assertDontSee($meta['date']);

        $this->save($concert, ['details' => ['mapsUrl' => 'javascript:alert(1)']])->assertSessionHasErrors('details.mapsUrl');
    }

    public function test_hapus_event_ikut_menghapus_tamu(): void
    {
        $concert = $this->event(false);
        $this->guest($concert, 'Dina');
        $concert->delete();

        $this->assertSame(0, Invitation::query()->count());
    }

    public function test_tamu_konfirmasi_hadir_dengan_batas_orang(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');

        $this->get('/u/dina')->assertOk()->assertSee('Konfirmasi kehadiran')->assertSee('Undangan berlaku untuk maksimal 2 orang.')
            ->assertSee('value="2"', false)->assertDontSee('value="3"', false);

        $this->post('/u/dina/konfirmasi', ['rsvp' => 'yes', 'count' => 3])->assertSessionHasErrors('count');
        $this->assertNull($g->fresh()->rsvp);

        $this->post('/u/dina/konfirmasi', ['rsvp' => 'yes', 'count' => 2])->assertRedirect(route('invitations.show', 'dina') . '#rsvp');
        $g->refresh();
        $this->assertSame('yes', $g->rsvp);
        $this->assertSame(2, $g->rsvp_count);
        $this->assertNotNull($g->rsvp_at);
        $this->get('/u/dina')->assertSee('Kehadiran untuk 2 orang sudah tercatat.')->assertSee('Ubah jawaban')->assertDontSee('name="rsvp"', false);
        $this->get('/u/dina?ubah=1')->assertSee('name="rsvp"', false);

        $this->post('/u/dina/konfirmasi', ['rsvp' => 'no', 'count' => 2])->assertRedirect();
        $g->refresh();
        $this->assertSame('no', $g->rsvp);
        $this->assertSame(0, $g->rsvp_count);
        $this->get('/u/dina')->assertSee('Kabar tidak hadir sudah tercatat.');

        $this->post('/u/dina/konfirmasi', ['rsvp' => 'mungkin'])->assertSessionHasErrors('rsvp');
        $this->post('/u/tidak-ada/konfirmasi', ['rsvp' => 'yes', 'count' => 1])->assertNotFound();
    }

    public function test_konfirmasi_ditutup_setelah_hari_acara_atau_dimatikan(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');
        $data = $concert->data;
        $data['meta']['startAt'] = now()->subDay()->format('Y-m-d\TH:i');
        $concert->forceFill(['data' => $data, 'published_data' => $data])->save();

        $this->get('/u/dina')->assertDontSee('Konfirmasi kehadiran');
        $this->post('/u/dina/konfirmasi', ['rsvp' => 'yes', 'count' => 1])->assertSessionHasErrors('rsvp');
        $this->assertNull($g->fresh()->rsvp);

        $data['meta']['startAt'] = now()->format('Y-m-d') . 'T00:01';
        $concert->forceFill(['data' => $data, 'published_data' => $data])->save();
        $this->get('/u/dina')->assertSee('Konfirmasi kehadiran');

        $admin = $this->admin();
        $this->actingAs($admin);
        $form = $this->form($concert, ['rsvpMax' => 1]);
        unset($form['rsvp']);
        $this->post(route('admin.invitations.save', $concert), $form)->assertRedirect(route('admin.invitations', $concert));
        $this->assertFalse(Invitations::settings($concert->fresh())['rsvp']);
        auth()->logout();
        $this->get('/u/dina')->assertDontSee('Konfirmasi kehadiran');

        $this->actingAs($admin);
        $this->save($concert, ['rsvp' => '1', 'rsvpMax' => 1])->assertRedirect();
        $this->save($concert, ['rsvp' => '1', 'rsvpMax' => 99])->assertSessionHasErrors('rsvpMax');
        $this->assertSame(1, Invitations::settings($concert->fresh())['rsvpMax']);
        auth()->logout();
        $this->get('/u/dina')->assertSee('Undangan berlaku untuk 1 orang.')->assertSee('name="count" value="1"', false);
    }

    public function test_rekap_konfirmasi_di_admin_dan_csv(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $this->guest($concert, 'Dina')->forceFill(['rsvp' => 'yes', 'rsvp_count' => 2, 'rsvp_at' => now()])->save();
        $this->guest($concert, 'Evan')->forceFill(['rsvp' => 'yes', 'rsvp_count' => 1, 'rsvp_at' => now()])->save();
        $this->guest($concert, 'Kevin')->forceFill(['rsvp' => 'no', 'rsvp_at' => now()])->save();
        $this->guest($concert, 'Maria');

        $this->assertSame(['yes' => 2, 'people' => 3, 'no' => 1, 'none' => 1], Invitations::rsvpSummary($concert));
        $this->get(route('admin.invitations', $concert))->assertOk()
            ->assertSee('Hadir, 3 orang')->assertSee('Hadir 2 orang')->assertSee('Hadir 1 orang')->assertSee('Tidak hadir')->assertSee('Belum jawab')
            ->assertSee('Tamu bisa konfirmasi hadir');

        $csv = $this->get(route('admin.invitations.export', $concert))->streamedContent();
        $this->assertStringContainsString('Konfirmasi', $csv);
        $this->assertMatchesRegularExpression('/Dina,.*,Hadir,2,/', $csv);
        $this->assertMatchesRegularExpression('/Kevin,.*,"Tidak hadir",,/', $csv);
    }

    public function test_satu_simpan_menyimpan_semua_bagian_sekaligus(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->event();
        $natal3 = InvitationTemplate::query()->where('key', 'natal-3')->firstOrFail();

        $this->save($concert, [
            'template_id' => (string) $natal3->id,
            'tpl' => ['occasion' => 'natal', 'name' => 'Natal Singkat', 'greeting' => 'Hai', 'title' => 'Datang ya!', 'body' => '<p><strong>[nama tamu]</strong>, ditunggu.</p>', 'closing' => 'Salam', 'button' => 'Buka'],
            'theme' => 'natal-salju',
            'details' => ['title' => 'Natal Bersama', 'subtitle' => '', 'date' => 'Kamis, 24 Desember 2026', 'time' => '18.00 WIB', 'venue' => 'Aula', 'address' => '', 'mapsUrl' => ''],
            'rundown' => [['time' => '18.00', 'text' => 'Ibadah']],
            'rsvpMax' => 3,
            'names' => ["Dina\nEvan"],
        ])->assertRedirect(route('admin.invitations', $concert) . '#link-baru')->assertSessionHas('created')->assertSessionHas('status', 'Tersimpan.');

        $concert->refresh();
        $s = Invitations::settings($concert);
        $this->assertSame($natal3->id, $concert->invitation_template_id);
        $this->assertSame('Datang ya!', $natal3->fresh()->title);
        $this->assertSame('natal-salju', $s['theme']);
        $this->assertSame('Natal Bersama', $s['details']['title']);
        $this->assertSame([['time' => '18.00', 'text' => 'Ibadah']], $s['rundown']);
        $this->assertTrue($s['rsvp']);
        $this->assertSame(3, $s['rsvpMax']);
        $this->assertSame(['Dina', 'Evan'], $concert->invitations()->orderBy('id')->pluck('name')->all());

        $this->get('/u/dina')->assertSee('Datang ya!')->assertSee('Natal Bersama')->assertSee('Ibadah')->assertSee('maksimal 3 orang');

        $this->save($concert, ['rsvpMax' => 99, 'names' => ['Kevin']])->assertSessionHasErrors('rsvpMax');
        $this->assertSame(2, $concert->invitations()->count());
        $this->assertSame(3, Invitations::settings($concert->fresh())['rsvpMax']);
    }
}
