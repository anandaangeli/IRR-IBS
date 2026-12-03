<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Teks kaya dari CKEditor: selalu disanitasi sebelum disimpan atau ditampilkan. */
class Html
{
    /** Penanda Tab dari editor (EM SPACE). */
    private const TAB = "\u{2003}";

    /** Teks lama (tanpa tag) dijadikan paragraf per baris; HTML dibersihkan dari tag/atribut di luar daftar putih.
     *  $tabs: khusus tampilan baca/cetak, teks sesudah Tab diratakan ke kanan (label kiri, nilai kanan). */
    public static function rich(?string $s, bool $tabs = false): string
    {
        $s = trim((string) $s);
        if ($s === '') {
            return '';
        }
        if (! preg_match('/<\/?(p|ul|ol|li|table|figure|br|strong|em|u)\b/i', $s)) {
            $s = collect(preg_split('/\R/', $s))->map(fn ($l) => '<p>'.e($l).'</p>')->implode('');
        }
        // Daftar putih: hanya tag ini yang lolos, sisanya (mis. script) dibuang
        static $san;
        $san ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowElement('p', ['class'])->allowElement('figure', ['class'])->allowElement('table')
            ->allowElement('thead')->allowElement('tbody')->allowElement('tr')->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('th', ['colspan', 'rowspan'])->allowElement('ul')->allowElement('ol')->allowElement('li')
            ->allowElement('strong')->allowElement('em')->allowElement('u')->allowElement('br')
            ->forceAttribute('table', 'class', 'rich-table'));
        $out = $san->sanitize($s);

        return $tabs ? preg_replace_callback('#<p([^>]*)>(.*?)</p>#su', fn ($m) => str_contains($m[2], self::TAB)
            ? "<p{$m[1]}><span class=\"tabrow\"><span>".implode('</span><span>', array_map(fn ($x) => preg_replace('/^[\s\x{00a0}]+|[\s\x{00a0}]+$/u', '', $x), preg_split('/[\s\x{00a0}]*\x{2003}[\s\x{00a0}\x{2003}]*/u', $m[2]))).'</span></span></p>' : $m[0], $out) : $out;
    }
}
