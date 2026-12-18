<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialsTest extends TestCase
{
    use RefreshDatabase;

    private function live(array $data): Concert
    {
        return Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);
    }

    public function test_section_official_ada_di_data_lama(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        unset($data['officials']);
        $data['sections'] = array_values(array_filter($data['sections'], fn ($s) => $s['key'] !== 'officials'));
        $norm = ConcertDefaults::normalize($data);

        $this->assertSame([], $norm['officials']);
        $last = end($norm['sections']);
        $this->assertSame(['officials', true, 'Official', 'Tim', 'Official'], [$last['key'], $last['visible'], $last['navLabel'], $last['title'], $last['titleAccent']]);
    }

    public function test_kosong_tidak_tampil(): void
    {
        $this->live(ConcertDefaults::template('natal-messiah'));
        $this->get('/')->assertOk()->assertDontSee('id="officials"', false);
    }

    public function test_tampil_bisa_dimatikan_dan_dipindah(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['officials'] = [['group' => '', 'people' => [
            ['name' => 'Andreas Wibowo'], ['name' => 'Maria Lestari', 'notes' => ['Koordinator']],
        ]]];
        $concert = $this->live(ConcertDefaults::normalize($data));

        $html = $this->get('/')->assertOk()->assertSee('id="officials"', false)->assertSee('Andreas Wibowo')->assertSee('data-nav="Official"', false)->getContent();
        $this->assertGreaterThan(strpos($html, 'id="accompanists"'), strpos($html, 'id="officials"'));

        $sections = $concert->published_data['sections'];
        $official = collect($sections)->firstWhere('key', 'officials');
        $rest = array_values(array_filter($sections, fn ($s) => $s['key'] !== 'officials'));
        array_unshift($rest, $official);
        $moved = ConcertDefaults::normalize(array_merge($concert->published_data, ['sections' => $rest]));
        $concert->forceFill(['data' => $moved, 'published_data' => $moved])->save();
        $html = $this->get('/')->getContent();
        $this->assertLessThan(strpos($html, 'id="rules"'), strpos($html, 'id="officials"'));

        $off = $moved;
        $off['sections'][0]['visible'] = false;
        $concert->forceFill(['data' => $off, 'published_data' => $off])->save();
        $this->get('/')->assertDontSee('id="officials"', false);
    }
}
