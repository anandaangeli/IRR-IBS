<?php

namespace App\Support;

use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR tanda tangan: berisi tautan verifikasi bertanda tangan (tanpa data pribadi), dengan logo IBS di tengah. */
class QrSign
{
    /** Tautan verifikasi. $signer: 'prep' (pembuat) atau id baris riwayat persetujuan. */
    public static function url(int $documentId, string|int $signer): string
    {
        return rtrim(config('app.url'), '/')."/v/{$documentId}/{$signer}/".self::sig($documentId, $signer);
    }

    /** Tanda tangan pendek (16 hex, HMAC dengan APP_KEY) supaya QR tidak padat dan mudah dipindai. */
    public static function sig(int|string $documentId, string|int $signer): string
    {
        return substr(hash_hmac('sha256', "qr|{$documentId}|{$signer}", (string) config('app.key')), 0, 16);
    }

    /** SVG QR. Koreksi galat level H (±30% boleh tertutup); logo hanya menutup ±5% area, aman dipindai. */
    public static function svg(string $content, int $size = 120): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, 0), new SvgImageBackEnd)))
            ->writeString($content, Encoder::DEFAULT_BYTE_MODE_ENCODING, ErrorCorrectionLevel::H());
        $svg = trim(preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg));

        // Tempel logo IBS di tengah QR bila filenya ada
        $logo = public_path('ibs-logo.png');
        if (! is_file($logo)) {
            return $svg;
        }
        $box = round($size * 0.24, 2); // kotak putih di tengah
        $pad = round($size * 0.02, 2);
        $pos = round(($size - $box) / 2, 2);
        $img = '<rect x="'.$pos.'" y="'.$pos.'" width="'.$box.'" height="'.$box.'" rx="'.round($box * 0.12, 2).'" fill="#fff"/>'
            .'<image x="'.($pos + $pad).'" y="'.($pos + $pad).'" width="'.($box - 2 * $pad).'" height="'.($box - 2 * $pad).'" preserveAspectRatio="xMidYMid meet" href="data:image/png;base64,'.base64_encode(file_get_contents($logo)).'"/>';

        return preg_replace('#</svg>\s*$#', $img.'</svg>', $svg);
    }
}
