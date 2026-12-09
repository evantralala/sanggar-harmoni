<?php

namespace Tests\Unit;

use App\Support\ConcertDefaults;
use PHPUnit\Framework\TestCase;

class ConcertDefaultsTest extends TestCase
{
    public function test_normalize_stabil_dan_membuang_isian_aneh(): void
    {
        $dirty = ['theme' => ['bg' => 'merah', 'ornament' => 'tidak-ada', 'ornamentStrength' => 900], 'meta' => 'bukan array'];
        $a = ConcertDefaults::normalize($dirty);

        $this->assertSame($a, ConcertDefaults::normalize($a));
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $a['theme']['bg']);
        $this->assertArrayHasKey($a['theme']['ornament'], ConcertDefaults::ORNAMENTS);
        $this->assertSame(100, $a['theme']['ornamentStrength']);
    }

    public function test_ornamen_gambar_sendiri_tanpa_gambar_jadi_tanpa_ornamen(): void
    {
        $t = ConcertDefaults::normalizeTheme(['ornament' => 'custom', 'ornamentImage' => '']);
        $this->assertSame('none', $t['ornament']);
    }

    public function test_semua_tema_bawaan_valid(): void
    {
        foreach (array_keys(ConcertDefaults::THEME_PRESETS) as $id) {
            $t = ConcertDefaults::normalizeTheme(ConcertDefaults::presetTheme($id));
            $this->assertSame($id, $t['preset']);
            $this->assertNotSame('none', $t['ornament']);
        }
    }

    public function test_ikon_ikut_ornamen_tema(): void
    {
        $p = ConcertDefaults::iconParams(ConcertDefaults::presetTheme('lebaran-zamrud'));
        $this->assertSame('lebaran', $p['g']);
        $this->assertStringContainsString('<svg', ConcertDefaults::iconSvg($p['g'], '#' . $p['b'], '#' . $p['c']));
    }
}
