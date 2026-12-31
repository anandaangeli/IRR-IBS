<?php

namespace App\Support;

/** Barcode Code 128 (set B) sebagai SVG inline, tanpa dependensi. */
class Code128
{
    private const P = '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232 2331112';

    // Ubah teks jadi gambar barcode (SVG)
    public static function svg(string $text, int $height = 40): string
    {
        // Pola lebar garis tiap karakter; 104 = kode awal (Start B), 106 = kode akhir (Stop)
        $p = explode(' ', self::P);
        $codes = [104];
        $sum = 104;
        foreach (str_split($text) as $i => $ch) {
            $c = max(0, min(94, ord($ch) - 32));
            $codes[] = $c;
            $sum += $c * ($i + 1);
        }
        $codes[] = $sum % 103; // karakter cek supaya pemindai bisa mendeteksi salah baca
        $codes[] = 106;

        // Gambar tiap pola: indeks genap = garis hitam, ganjil = jarak kosong
        $x = 10;
        $bars = '';
        foreach ($codes as $c) {
            foreach (str_split($p[$c]) as $k => $w) {
                if ($k % 2 === 0) {
                    $bars .= "<rect x=\"$x\" y=\"0\" width=\"$w\" height=\"$height\"/>";
                }
                $x += (int) $w;
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.($x + 10)."\" height=\"$height\" preserveAspectRatio=\"none\" style=\"width:100%\" fill=\"#000\">$bars</svg>";
    }
}
