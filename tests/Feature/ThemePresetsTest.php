<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ThemePresetsTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = [
        'natal-lonceng', 'natal-salju', 'natal-betlehem', 'lebaran-ketupat', 'lebaran-geometri', 'lebaran-bulan',
        'paskah-lili', 'paskah-kupu', 'paskah-fajar', 'merdeka-pita', 'merdeka-parang', 'merdeka-garuda',
        'jepang-fuji', 'jepang-kipas', 'jepang-tsuru', 'imlek-koin', 'imlek-petasan', 'imlek-simpul',
        'festival-neon', 'festival-pastel', 'festival-retro', 'festival-panggung',
    ];

    public function test_empat_tema_bawaan_per_acara(): void
    {
        $groups = ConcertDefaults::presetGroups();
        $this->assertSame(array_values(ConcertDefaults::PRESET_GROUPS), array_keys($groups));
        foreach ($groups as $label => $ids) {
            $this->assertCount($label === 'Natal' ? 5 : 4, $ids, $label);
        }
        $this->assertCount(29, ConcertDefaults::THEME_PRESETS);
    }

    public function test_tema_baru_punya_ornamen_lengkap_dan_berbeda(): void
    {
        $seen = [];
        foreach (self::NEW as $key) {
            $preset = ConcertDefaults::THEME_PRESETS[$key];
            $this->assertSame($key, $preset['ornament']);
            $this->assertArrayHasKey($key, ConcertDefaults::ORNAMENTS);
            $this->assertArrayHasKey($key, ConcertDefaults::ICON_GLYPHS);
            foreach (['top' => 'orn-top', 'bottom' => 'orn-bottom', 'glyph' => 'orn-glyph'] as $place => $class) {
                $svg = trim(view('partials.ornament', ['key' => $key, 'place' => $place, 'uid' => 'h', 'img' => ''])->render());
                $this->assertMatchesRegularExpression('/^<svg class="[^"]*\\b' . $class . '\\b/', $svg, "$key $place");
                $this->assertStringContainsString('currentColor', $svg, "$key $place");
                $this->assertArrayNotHasKey(md5($svg), $seen, "$key $place sama dengan " . ($seen[md5($svg)] ?? ''));
                $seen[md5($svg)] = "$key $place";
            }
            $icon = ConcertDefaults::iconSvg($key, '#000000', '#ffffff');
            $this->assertStringNotContainsString('var(--bg)', $icon);
        }
    }

    public function test_warna_bawaan_tema_baru_berbeda(): void
    {
        $pairs = [];
        foreach (ConcertDefaults::THEME_PRESETS as $id => $p) {
            $pair = strtolower($p['bg'] . $p['accent']);
            $this->assertNotContains($pair, $pairs, $id);
            $pairs[] = $pair;
            foreach (['headingFont', 'bodyFont', 'accentFont'] as $f) {
                $this->assertArrayHasKey($p[$f], ConcertDefaults::FONTS, "$id $f");
            }
        }
    }

    public function test_tema_baru_dipakai_halaman_publik_undangan_dan_admin(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['theme'] = ConcertDefaults::presetTheme('jepang-kipas');
        $concert = Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);
        $concert->invitations()->create(['name' => 'Dina', 'slug' => 'dina']);

        $this->get('/')->assertOk()->assertSee('--gold: #b23a2e', false)->assertSee('kipclipf', false);
        $this->get('/u/dina')->assertOk()->assertSee('--gold: #b23a2e', false)->assertSee('class="orn orn-top"', false);
        $this->get(route('icon', ['g' => 'jepang-kipas', 'b' => '000000', 'c' => 'ffffff']))->assertOk();

        $user = User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'a@contoh.com', 'password' => Hash::make('passwordlama')]);
        $this->actingAs($user)->get(route('admin.edit', $concert))->assertOk()
            ->assertSee('Anniversary Jepang')->assertSee('Jepang Kipas')->assertSee('Bangau kertas');
    }

    public function test_label_tema_dan_ornamen_punya_terjemahan(): void
    {
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        $labels = array_merge(
            array_values(ConcertDefaults::ORNAMENTS),
            array_column(ConcertDefaults::THEME_PRESETS, 'label'),
            array_values(ConcertDefaults::PRESET_GROUPS),
            array_values(\App\Support\Invitations::OCCASIONS),
        );
        foreach ($labels as $label) {
            $this->assertArrayHasKey($label, $en, $label);
        }
    }
}
