<?php

namespace Tests\Unit;

use App\Support\Html;
use PHPUnit\Framework\TestCase;

class HtmlTest extends TestCase
{
    public function test_rich_text_is_sanitized_and_legacy_plain_text_kept_per_line(): void
    {
        $out = Html::rich('<p class="indent-1">a&nbsp;&nbsp;b</p><script>alert(1)</script><img src=x onerror=alert(1)><table><tr><td>1</td></tr></table>');
        $this->assertStringContainsString('indent-1', $out);
        $this->assertStringContainsString('<td>1</td>', $out);
        $this->assertStringNotContainsString('script', $out);
        $this->assertStringNotContainsString('onerror', $out);
        $this->assertStringNotContainsString('<img', $out);
        $this->assertSame('<p>satu</p><p>&lt;b&gt;dua</p>', Html::rich("satu\n<b>dua"));
        $this->assertSame('', Html::rich(null));
    }

    public function test_tab_marker_becomes_label_and_right_aligned_value(): void
    {
        $out = Html::rich("<p>Antena PKS BM\u{2003}436</p><p>biasa</p>", tabs: true);
        $this->assertStringContainsString('<span class="tabrow"><span>Antena PKS BM</span><span>436</span></span>', $out);
        $this->assertStringContainsString('<p>biasa</p>', $out);
        $this->assertStringNotContainsString('tabrow', Html::rich("<p>a\u{2003}b</p>"));
        // Tab di awal saja (mis. judul yang digeser) tidak diratakan kanan
        $this->assertStringNotContainsString('tabrow', Html::rich("<p>\u{2003}\u{2003}IBC</p>", tabs: true));
        $this->assertStringContainsString('<span style="padding-left:2em">Pole</span><span>12</span>', Html::rich("<p>\u{2003}\u{2003}Pole\u{2003}\u{2003}12</p>", tabs: true));
    }

    public function test_italic_from_editor_is_kept(): void
    {
        // CKEditor menulis huruf miring sebagai <i>, bukan <em>
        $this->assertSame('<p>satu <i>miring</i> dua</p>', Html::rich('<p>satu <i>miring</i> dua</p>'));
        $this->assertSame('<i>miring</i>', Html::rich('<i>miring</i>'));
    }
}
