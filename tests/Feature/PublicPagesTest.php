<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_depan_tanpa_event_menampilkan_segera_hadir(): void
    {
        $this->get('/')->assertOk()->assertSee('Segera hadir');
    }

    public function test_halaman_depan_menampilkan_event_yang_tayang(): void
    {
        $data = ConcertDefaults::blank();
        $data['meta']['title'] = 'Konser Uji';
        Concert::create(['name' => 'Uji', 'data' => $data, 'published_data' => $data, 'is_live' => true]);

        $this->get('/')->assertOk()->assertSee('Konser Uji');
    }

    public function test_draft_tidak_terlihat_sebelum_ditayangkan(): void
    {
        $live = ConcertDefaults::blank();
        $live['meta']['title'] = 'Versi Tayang';
        $draft = $live;
        $draft['meta']['title'] = 'Versi Draft';
        Concert::create(['name' => 'Uji', 'data' => $draft, 'published_data' => $live, 'is_live' => true]);

        $this->get('/')->assertSee('Versi Tayang')->assertDontSee('Versi Draft');
    }

    public function test_ikon_tab_berupa_svg(): void
    {
        $this->get('/icon.svg?g=lebaran&b=052219&c=dcc074')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_halaman_tidak_ada_memakai_halaman_error_sendiri(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_admin_wajib_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_login_pakai_username(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Admin', 'username' => 'adminutama', 'email' => 'adminutama@admin.local',
            'password' => bcrypt('rahasia-panjang'),
        ]);

        $this->post('/admin/login', ['username' => 'adminutama', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/admin/login', ['username' => 'adminutama', 'password' => 'rahasia-panjang'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_semua_template_bisa_dipakai_membuat_event(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Admin', 'username' => 'adminutama', 'email' => 'adminutama@admin.local', 'password' => bcrypt('x'),
        ]);

        foreach (array_keys(ConcertDefaults::TEMPLATES) as $key) {
            $this->assertNotNull(ConcertDefaults::template($key), "Template {$key} rusak");
            $this->actingAs($user)->post('/admin/event', ['name' => "Uji {$key}", 'from' => "tpl:{$key}"])->assertRedirect();
        }
        $this->assertSame(count(ConcertDefaults::TEMPLATES), Concert::query()->count());
        $this->assertSame('lebaran', Concert::query()->where('name', 'Uji lebaran')->first()->content()['theme']['ornament']);
    }

    public function test_perintah_template_menambah_event_draft_tanpa_dobel(): void
    {
        $this->artisan('event:template')->assertSuccessful();
        $this->artisan('event:template')->assertSuccessful();
        $this->assertSame(count(ConcertDefaults::TEMPLATES), Concert::query()->count());
        $this->assertSame(0, Concert::query()->where('is_live', true)->count());
    }

    public function test_simpan_draft_lalu_tayangkan(): void
    {
        $user = User::query()->forceCreate([
            'name' => 'Admin', 'username' => 'adminutama', 'email' => 'adminutama@admin.local', 'password' => bcrypt('x'),
        ]);
        $event = Concert::create(['name' => 'Uji', 'data' => ConcertDefaults::blank(), 'is_live' => false]);

        $data = ConcertDefaults::blank();
        $data['meta']['title'] = 'Judul Baru';
        $this->actingAs($user)
            ->postJson("/admin/event/{$event->id}/simpan", ['name' => 'Uji 2', 'data' => $data])
            ->assertOk()->assertJson(['live' => false, 'unpublished' => true, 'name' => 'Uji 2']);

        $this->actingAs($user)->postJson("/admin/event/{$event->id}/tayangkan")->assertOk()->assertJson(['live' => true]);
        $this->get('/')->assertSee('Judul Baru');
    }
}
