<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function test_format_sebagian_kata_dan_perataan_per_paragraf_tetap_utuh(): void
    {
        $html = '<p style="text-align: center;">Malam <strong><em><u><span style="font-size: 28px;">kudus</span></u></em></strong> sunyi senyap</p>'
            . '<p style="text-align: left;">Kiri</p><p style="text-align: right;">Kanan</p><p style="text-align: justify;">Rata</p>';

        $this->assertSame($html, RichText::clean($html));
    }

    public function test_ukuran_dari_quill_di_tag_tebal_tetap_tersimpan(): void
    {
        $quill = '<p style="text-align: center;">Konser <strong style="font-size: 28px;"><em><u>malam</u></em></strong> ini</p>';
        $clean = RichText::clean($quill);

        $this->assertSame('<p style="text-align: center;">Konser <span style="font-size: 28px;"><strong><em><u>malam</u></em></strong></span> ini</p>', $clean);
        $this->assertSame($clean, RichText::clean($clean));
    }

    public function test_teks_lama_jadi_paragraf(): void
    {
        $this->assertSame('<p>Satu &amp; dua</p><p>Baris<br>kedua</p>', RichText::clean("Satu & dua\n\nBaris\nkedua"));
        $this->assertSame('', RichText::clean("  \n "));
        $this->assertSame('', RichText::clean(null));
    }

    public function test_html_berbahaya_dibuang(): void
    {
        $dirty = '<p onclick="alert(1)" style="color:red;text-align:right;background:url(javascript:alert(1))">A<script>alert(1)</script>'
            . '<img src=x onerror=alert(1)><a href="javascript:alert(1)">link</a><span style="font-size: 99px; color: red">B</span></p>'
            . '<iframe src="//evil.test"></iframe><style>p{}</style>';
        $clean = RichText::clean($dirty);

        $this->assertSame('<p style="text-align: right;">AlinkB</p>', $clean);
        foreach (['script', 'onerror', 'onclick', 'javascript', 'iframe', 'img', 'color', '99px', '<a'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
    }

    public function test_tag_setara_dan_kelas_quill_dinormalkan(): void
    {
        $this->assertSame(
            '<p style="text-align: center;"><strong>tebal</strong> <em>miring</em></p><p><br></p><p>akhir</p>',
            RichText::clean('<div class="ql-align-center"><b>tebal</b> <i>miring</i></div><p><br></p><p>akhir</p><p><br></p>')
        );
    }

    public function test_hasil_stabil_kalau_dibersihkan_ulang(): void
    {
        $a = RichText::clean('<p>x <u>y</u> <span style="font-size:14px">z</span></p><h2>Judul</h2>teks lepas');
        $this->assertSame($a, RichText::clean($a));
        $this->assertSame("x y z\n\nJudul\n\nteks lepas", RichText::text($a));
    }
}
