<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeopleNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_keterangan_orang_dirapikan(): void
    {
        $data = ConcertDefaults::blank();
        $data['conductors'] = [['name' => 'Konduktor', 'notes' => ['  Paroki   Santo Yusup ', '', null, str_repeat('a', 200), 'Tiga', 'Empat', 'Lima', 'Enam']]];
        $data['soloists'] = [['name' => 'Solois', 'notes' => 'bukan daftar']];
        $data['composers'] = [['name' => 'Komposer']];

        $d = ConcertDefaults::normalize($data);

        $this->assertSame(['Paroki Santo Yusup', str_repeat('a', 120), 'Tiga', 'Empat', 'Lima'], $d['conductors'][0]['notes']);
        $this->assertSame([], $d['soloists'][0]['notes']);
        $this->assertSame([], $d['composers'][0]['notes']);
    }

    public function test_keterangan_anggota_dan_pengiring(): void
    {
        $data = ConcertDefaults::blank();
        $data['members'] = [['group' => 'Sopran', 'people' => [['name' => 'Clara', 'leader' => true, 'notes' => ['Paroki Kristus Raja']], ['name' => 'Felicia']]]];
        $data['accompanists'] = [['group' => 'Biola', 'names' => "Andi *\nBudi"]];

        $d = ConcertDefaults::normalize($data);

        $this->assertSame(['Paroki Kristus Raja'], $d['members'][0]['people'][0]['notes']);
        $this->assertSame([], $d['members'][0]['people'][1]['notes']);
        $this->assertSame([], $d['accompanists'][0]['people'][0]['notes']);
    }

    public function test_keterangan_tampil_dan_legenda_bintang_hilang(): void
    {
        $data = ConcertDefaults::blank();
        $data['members'] = [['group' => 'Sopran', 'people' => [['name' => 'Clara', 'leader' => true, 'notes' => ['Paroki Kristus Raja']]]]];
        $data['accompanists'] = [['group' => 'Biola', 'people' => [['name' => 'Andi', 'leader' => true]]]];
        Concert::create(['name' => 'Uji', 'data' => $data, 'published_data' => $data, 'is_live' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Paroki Kristus Raja')
            ->assertDontSee('class="legend"', false)
            ->assertDontSee('leader / concert master');
        $this->assertStringContainsString('p-notes', file_get_contents(public_path('assets/js/main.js')));
    }

    public function test_editor_admin_punya_tombol_keterangan(): void
    {
        $user = User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama')]);
        $concert = Concert::create(['name' => 'Uji', 'data' => ConcertDefaults::blank()]);

        $this->actingAs($user)->get('/admin/event/' . $concert->id)->assertOk()
            ->assertSee('+ Tambah keterangan')
            ->assertSee('+ Keterangan')
            ->assertSee('Hapus keterangan');
    }
}
