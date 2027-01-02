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
        if (! preg_match('/<\/?(p|ul|ol|li|table|figure|br|strong|em|i|u)\b/i', $s)) {
            $s = collect(preg_split('/\R/', $s))->map(fn ($l) => '<p>'.e($l).'</p>')->implode('');
        }
        // Daftar putih: hanya tag ini yang lolos, sisanya (mis. script) dibuang
        static $san;
        $san ??= new HtmlSanitizer((new HtmlSanitizerConfig)
            ->allowElement('p', ['class'])->allowElement('figure', ['class'])->allowElement('table')
            ->allowElement('thead')->allowElement('tbody')->allowElement('tr')->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('th', ['colspan', 'rowspan'])->allowElement('ul')->allowElement('ol')->allowElement('li')
            ->allowElement('strong')->allowElement('em')->allowElement('i')->allowElement('u')->allowElement('br')
            ->forceAttribute('table', 'class', 'rich-table'));
        $out = $san->sanitize($s);

        return $tabs ? preg_replace_callback('#<p([^>]*)>(.*?)</p>#su', fn ($m) => self::tabRow($m[0], $m[1], $m[2]), $out) : $out;
    }

    // "label Tab nilai" jadi dua kolom, nilainya di ujung kanan. Tab di awal baris hanya menjorokkan, tetap seperti diketik.
    private static function tabRow(string $p, string $attr, string $text): string
    {
        preg_match('/^[\s\x{00a0}\x{2003}]*/u', $text, $lead);
        $rest = substr($text, strlen($lead[0]));
        if (! str_contains($rest, self::TAB)) {
            return $p;
        }
        $cols = array_map(fn ($x) => preg_replace('/^[\s\x{00a0}]+|[\s\x{00a0}]+$/u', '', $x), preg_split('/[\s\x{00a0}]*\x{2003}[\s\x{00a0}\x{2003}]*/u', $rest));
        $indent = mb_substr_count($lead[0], self::TAB); // 1 Tab selebar 1em, sama seperti di editor
        $style = $indent ? " style=\"padding-left:{$indent}em\"" : '';

        return "<p{$attr}><span class=\"tabrow\"><span{$style}>".implode('</span><span>', $cols).'</span></span></p>';
    }
}
