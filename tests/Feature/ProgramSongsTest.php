<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramSongsTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_lama_lagu_pindah_ke_program(): void
    {
        $old = [
            'program' => [
                ['type' => 'session', 'title' => 'Nubuat', 'items' => [
                    ['no' => '1', 'title' => 'Comfort ye, my people', 'performer' => 'Tenor'],
                    ['no' => '2', 'title' => 'Sambutan'],
                ]],
                ['type' => 'intermission', 'title' => 'Istirahat'],
            ],
            'songs' => [
                ['session' => 'Sesi I: Nubuat', 'items' => [
                    ['no' => '1', 'title' => 'Comfort ye my people', 'type' => 'Accompagnato', 'lyrics' => 'Comfort ye', 'notes' => 'Penghiburan'],
                    ['no' => '9', 'title' => 'Lagu tambahan', 'notes' => 'Tidak ada di program'],
                ]],
                ['session' => 'Encore', 'items' => [['title' => 'Malam Kudus']]],
            ],
        ];

        $d = ConcertDefaults::normalize($old);

        $this->assertArrayNotHasKey('songs', $d);
        $items = $d['program'][0]['items'];
        $this->assertSame('Comfort ye, my people', $items[0]['title']);
        $this->assertTrue($items[0]['song']['show']);
        $this->assertSame('Accompagnato', $items[0]['song']['type']);
        $this->assertSame('<p>Penghiburan</p>', $items[0]['song']['notes']);
        $this->assertFalse($items[1]['song']['show']);
        $this->assertSame('Lagu tambahan', $items[2]['title']);
        $this->assertSame('<p>Tidak ada di program</p>', $items[2]['song']['notes']);
        $this->assertSame([], $d['program'][1]['items']);
        $this->assertSame('Encore', $d['program'][2]['title']);
        $this->assertSame('Malam Kudus', $d['program'][2]['items'][0]['title']);
        $this->assertSame($d, ConcertDefaults::normalize($d));
    }

    public function test_karya_baru_di_program_otomatis_tampil_di_lagu(): void
    {
        $d = ConcertDefaults::normalize(['program' => [['type' => 'session', 'title' => 'A', 'items' => [['no' => '1', 'title' => 'Gloria']]]]]);

        $this->assertTrue($d['program'][0]['items'][0]['song']['show']);
        $this->assertSame('', $d['program'][0]['items'][0]['song']['lyrics']);
    }

    public function test_semua_template_lagu_ada_di_program(): void
    {
        foreach (array_keys(ConcertDefaults::TEMPLATES) as $key) {
            $raw = json_decode(file_get_contents(resource_path("templates/$key.json")), true);
            $this->assertArrayNotHasKey('songs', $raw, $key);
            $d = ConcertDefaults::template($key);
            $shown = collect($d['program'])->flatMap(fn ($b) => $b['items'])->filter(fn ($i) => $i['song']['show']);
            $this->assertGreaterThan(0, $shown->count(), $key);
        }
    }

    public function test_tanggal_dan_jam_otomatis_dari_waktu_mulai(): void
    {
        $d = ConcertDefaults::normalize(['meta' => ['startAt' => '2026-12-19T19:00', 'date' => '', 'time' => '']]);
        $shown = ConcertDefaults::display($d);

        $this->assertSame('', $d['meta']['date']);
        $this->assertSame('Sabtu, 19 Desember 2026', $shown['meta']['date']);
        $this->assertSame('19.00 WIB', $shown['meta']['time']);

        $own = ConcertDefaults::display(ConcertDefaults::normalize(['meta' => ['startAt' => '2026-12-19T19:00', 'date' => 'Malam Natal', 'time' => 'Pukul 7 malam']]));
        $this->assertSame('Malam Natal', $own['meta']['date']);
        $this->assertSame('Pukul 7 malam', $own['meta']['time']);
    }

    public function test_halaman_publik_memakai_tanggal_otomatis_dan_lagu_dari_program(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['meta']['date'] = '';
        $data['meta']['startAt'] = '2026-12-20T18:30';
        Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Minggu, 20 Desember 2026')
            ->assertSee('Comfort ye, comfort ye my people', false);
    }
}
