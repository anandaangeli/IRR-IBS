<?php

namespace App\Services;

use App\Models\MasterSite;

// DATA CONTOH: pengganti sementara sistem riwayat P&L yang belum jadi.
// Susunan PDF meniru contoh P&L jadi (lembar ringkas, hitungan 5 tahun, Summary Review); semua angka rekaan.
// Kalau API aslinya sudah ada, ganti isi list() dan pdf(), lalu matikan PNL_HISTORY_DUMMY.
class DummyPnlHistory
{
    /** Id penanda "pakai P&L contoh" pada reuse_pnl (id lampiran asli selalu positif). */
    public const REUSE_ID = -1;

    // Berkas pendukung yang di riwayat hanya boleh dilihat: kind => judul
    public const SUPPORT = ['customer' => 'Customer and Revenue Projection', 'layout' => 'Layout Building', 'antena' => 'Data Antenna & Pole Existing'];

    private string $page = ''; // perintah gambar halaman yang sedang disusun

    // Riwayat sebuah site, sudah diurutkan dari yang terbaru
    public function list(string $siteId): array
    {
        return array_map(function ($ago) use ($siteId) {
            $year = now()->year - $ago;
            $url = fn (string $kind) => '/documents/pnl-dummy?site_id='.urlencode($siteId)."&year={$year}&kind={$kind}";

            return [
                'year' => $year,
                'document_no' => "CONTOH/IBC/12/{$year}/0001",
                'pnl_url' => $url('pnl'),
                'summary_url' => $url('summary'),
                'docs' => array_map(fn ($kind, $label) => ['label' => $label, 'url' => $url($kind)], array_keys(self::SUPPORT), self::SUPPORT),
            ];
        }, [1, 6, 12]);
    }

    // PDF "pnl" dua halaman atau "summary" satu halaman; angkanya tetap untuk site dan tahun yang sama
    public function pdf(string $siteId, int $year, string $kind): string
    {
        $site = MasterSite::where('site_id', $siteId)->first();
        $name = $site?->site_name ?: $siteId;
        $f = $this->figures($siteId, $year);

        if (isset(self::SUPPORT[$kind])) {
            return $this->build([$this->supportPage($name, $year, self::SUPPORT[$kind], $f)]);
        }

        return $this->build($kind === 'summary'
            ? [$this->summaryPage($name, $year, $f)]
            : [$this->sheetPage($name, $site, $year, $f), $this->calcPage($name, $year, $f)]);
    }

    // Hitungan 5 tahun dari satu angka pendapatan rekaan
    private function figures(string $siteId, int $year): array
    {
        $revenue = (100 + crc32("{$siteId}-{$year}") % 150) * 1000000;
        $years = [];
        foreach (range(0, 4) as $i) {
            $share = $i < 3 ? 55 : 60; // bagi hasil ke pengelola gedung
            $r = ['revenue' => $revenue, 'share' => $share, 'rent' => (int) ($revenue * $share / 100),
                'referral' => $i ? 0 : 5000000, 'maintenance' => 4000000, 'sga' => (int) round(6000000 * 1.02 ** $i)];
            $r['opex'] = $r['rent'] + $r['referral'] + $r['maintenance'] + $r['sga'];
            $r['ebitda'] = $revenue - $r['opex'];
            $r['tax'] = (int) round($r['ebitda'] * 0.22);
            $r['net'] = $r['ebitda'] - $r['tax'];
            $years[] = $r;
        }
        $total = [];
        foreach (['revenue', 'rent', 'referral', 'maintenance', 'sga', 'opex', 'ebitda', 'tax', 'net'] as $k) {
            $total[$k] = array_sum(array_column($years, $k));
        }
        $npv = 0;
        foreach ($years as $i => $r) {
            $npv += $r['net'] / 1.1 ** ($i + 1); // bunga 10% per tahun
        }

        return ['years' => $years, 'total' => $total, 'npv' => (int) round($npv), 'margin' => (int) round($total['ebitda'] / $total['revenue'] * 100)];
    }

    // Halaman 1: lembar P&L ringkas
    private function sheetPage(string $name, ?MasterSite $site, int $year, array $f): string
    {
        $this->start($name);
        $this->text(50, 525, 'Product :', 11, true);
        $this->text(160, 525, 'Reseller & Manage Service', 10, true);
        $this->text(50, 508, 'Status P&L', 11, true);
        $this->text(160, 508, 'New', 10, true);
        $this->text(520, 525, 'Tanggal P&L:', 11, true);
        $this->right(790, 525, "07/12/{$year}", 11, true);

        // bingkai tiga kolom dan kotak Notes
        $this->box(40, 190, 760, 310);
        $this->line(40, 482, 800, 482);
        $this->line(40, 270, 800, 270);
        $this->line(300, 270, 300, 500);
        $this->line(530, 270, 530, 500);
        foreach ([[115, 'Site Information'], [360, 'Technical Information'], [620, 'Financial Summary']] as [$x, $title]) {
            $this->text($x, 487, $title, 11, true);
        }

        $info = ['Site Name' => $name, 'Address' => $site?->address, 'Area building' => $site?->region, 'Type of building' => $site?->building_type,
            'Status' => 'New Site', 'Total floor' => $site?->total_floor, 'No of building tower' => $site?->building_tower_count];
        $y = 468;
        foreach ($info as $label => $value) {
            $this->text(48, $y, $label);
            $this->text(155, $y, mb_strimwidth((string) ($value ?? '-'), 0, 28, '...'));
            $y -= 15;
        }

        $y = 468;
        foreach (['IBC' => null, 'Antena PKS BM' => '436', 'Antena Asset' => '', 'Jumlah Pole Makro' => '-',
            'OPENET' => null, 'Cable FO (Core)' => '-', 'Cable FO (meter)' => '-', 'Drop Wire (meter)' => '-', 'OTHERS' => null] as $label => $value) {
            $this->text($value === null ? 306 : 318, $y, $label, 9, $value === null);
            $this->text(470, $y, (string) $value);
            $y -= 15;
        }

        $y = 468;
        foreach (['Capex DAS' => '-', 'Capex /antenna' => '-', 'Contract Period (thn)' => '5', 'Interest rate /year' => '10%',
            'Total Revenue' => $this->rp($f['total']['revenue']), 'Total Capex' => '-', 'Total CoGS Rent' => $this->rp($f['total']['rent']),
            'Total CoGS Others' => $this->rp($f['total']['opex'] - $f['total']['rent'])] as $label => $value) {
            $this->text(560, $y, $label);
            $this->right(785, $y, $value);
            $y -= 15;
        }

        $this->box(548, 278, 243, 64);
        $y = 331;
        foreach (['IRR' => '-', 'NPV' => $this->rp($f['npv']), 'EBITDA margin' => "{$f['margin']}%", 'Payback (year)' => '-'] as $label => $value) {
            $this->text(560, $y, $label, 9, true);
            $this->right(785, $y, $value, 9, true);
            $y -= 15;
        }

        $this->text(45, 255, 'Notes:', 9, true);
        foreach (['1. Scope of work MS', '2. Semua perangkat milik BM', '3. Operator existing: contoh operator'] as $i => $note) {
            $this->text(45, 240 - $i * 15, $note);
        }
        $this->text(680, 255, 'Prepared by', 9, true);
        $this->line(650, 205, 760, 205);

        $this->text(45, 170, 'Approved by', 9, true);
        foreach (range(1, 5) as $i) {
            $x = 70 + ($i - 1) * 145;
            $this->text($x + 20, 150, "Approver {$i}", 9, true);
            $this->line($x, 90, $x + 100, 90);
        }

        return $this->page;
    }

    // Halaman 2: hitungan pendapatan, biaya, dan laba 5 tahun
    private function calcPage(string $name, int $year, array $f): string
    {
        $this->start($name);
        $this->text(40, 540, 'General', 10, true);
        $this->text(80, 525, 'Tax Rate');
        $this->right(330, 525, '22%');
        $this->text(80, 511, 'Interest Rate');
        $this->right(330, 511, '10%');

        $columns = [430, 505, 580, 655, 730, 805]; // tepi kanan Year 1-5 dan Total
        $this->text(40, 470, 'IRR Calculation', 10, true);
        foreach ($columns as $i => $x) {
            if ($i < 5) {
                $this->right($x, 484, (string) ($year + $i), 9, true);
            }
            $this->right($x, 470, $i < 5 ? 'Year '.($i + 1) : 'Total', 9, true);
        }
        $this->line(40, 465, 805, 465);

        $y = 450;
        $row = function (string $label, ?string $key, bool $bold = false, int $indent = 0) use (&$y, $columns, $f) {
            $this->text(40 + $indent, $y, $label, 9, $bold);
            if ($key) {
                foreach ([...$f['years'], $f['total']] as $i => $r) {
                    $this->right($columns[$i], $y, $this->rp($r[$key]), 9, $bold);
                }
            }
            $y -= 16;
        };
        $row('Revenues', null, true);
        $row('Operator', 'revenue', false, 40);
        $row('Total Revenue', 'revenue', true);
        $this->text(250, $y, 'Rev. Share', 9, true);
        foreach ($f['years'] as $i => $r) {
            $this->right($columns[$i], $y, "{$r['share']}%", 9, true);
        }
        $row('OPEX', null, true);
        $row('Rev. share to BM', 'rent', false, 40);
        $row('Referral fee', 'referral', false, 40);
        $row('Maintenance (PM + CM)', 'maintenance', false, 40);
        $row('SG&A', 'sga', false, 40);
        $row('Total OPEX', 'opex', true);
        $this->fill(40, $y - 4, 765, 15);
        $row('Total EBITDA', 'ebitda', true);
        $row('Tax Expense', 'tax');
        $row('Net Income', 'net', true);
        $this->line(40, $y + 10, 805, $y + 10);

        $this->box(40, $y - 75, 290, 68);
        $y -= 20;
        foreach (['IRR' => '-', 'NPV' => $this->rp($f['npv']), 'EBITDA margin' => "{$f['margin']}%", 'Payback' => '-'] as $label => $value) {
            $this->text(45, $y, $label, 9, true);
            $this->right(325, $y, $value, 9, true);
            $y -= 15;
        }

        return $this->page;
    }

    // Halaman Summary Review: identitas site dan tabel profil gedung
    private function summaryPage(string $name, int $year, array $f): string
    {
        $this->start(null);
        $this->text(345, 520, 'SUMMARY REVIEW', 14, true);
        $y = 485;
        foreach (['Nama Site' => $name, 'Nama Pemilik' => 'PT Contoh Pemilik Gedung', 'Alamat Pemilik' => 'Alamat contoh', 'Telp' => '-'] as $label => $value) {
            $this->text(80, $y, $label, 10, true);
            $this->text(330, $y, ': '.$value, 10, true);
            $y -= 16;
        }

        $rows = [['No.', 'Keterangan', 'Building Profile'], ['1', 'Scope Of Lease', 'Manage Service'], ['2', 'Obyek', 'Office Building'],
            ['3', 'Cost Infrastruktur', '-'], ['4', 'Total unit', '-'], ['5', 'Occupancy', '-'], ['6', 'Estimasi Total Tenant', '-'],
            ['7', 'Estimasi Revenue', $this->rp($f['years'][0]['revenue'])." / tahun ({$year})"]];
        $this->fill(80, 390, 680, 20, '0.2 0.65 0.9');
        foreach ($rows as $i => [$no, $label, $value]) {
            $y = 397 - $i * 20;
            $this->text(90, $y, $no, 10, ! $i);
            $this->text(130, $y, $label, 10, ! $i);
            $this->text(415, $y, $value, 10, ! $i);
            $this->line(80, $y - 7, 760, $y - 7);
        }
        foreach ([80, 120, 405, 760] as $x) {
            $this->line($x, 250, $x, 410);
        }
        $this->line(80, 410, 760, 410);

        return $this->page;
    }

    // Halaman sederhana untuk berkas pendukung contoh
    private function supportPage(string $name, int $year, string $title, array $f): string
    {
        $this->start($name);
        $this->text(80, 490, "{$title} {$year}", 14, true);
        $rows = match ($title) {
            self::SUPPORT['customer'] => ['Operator' => 'Operator contoh', 'Masa kontrak' => '5 tahun', 'Pendapatan per tahun' => $this->rp($f['years'][0]['revenue']), 'Total 5 tahun' => $this->rp($f['total']['revenue'])],
            self::SUPPORT['layout'] => ['Denah' => 'Gambar denah belum tersedia pada data contoh', 'Lokasi perangkat' => 'Contoh: ruang panel lantai dasar'],
            default => ['Jumlah antena' => '436', 'Jumlah pole' => '-', 'Keterangan' => 'Angka contoh'],
        };
        $y = 450;
        foreach ($rows as $label => $value) {
            $this->text(80, $y, $label, 11, true);
            $this->text(280, $y, $value, 11);
            $y -= 20;
        }

        return $this->page;
    }

    // Halaman baru: tanda data contoh, ditambah nama site di kanan atas
    private function start(?string $title): void
    {
        $this->page = '';
        $this->text(40, 570, 'DATA CONTOH - bukan angka asli', 9, true, '0.8 0.1 0.1');
        if ($title) {
            $this->right(800, 545, $title, 12, true);
        }
    }

    private function rp(int $n): string
    {
        return $n ? number_format($n, 0, ',', '.') : '-';
    }

    private function text(float $x, float $y, string $s, int $size = 9, bool $bold = false, string $color = '0 0 0'): void
    {
        // huruf bawaan PDF hanya mengenal Latin; karakter lain disederhanakan
        $s = addcslashes(mb_convert_encoding($s, 'Windows-1252', 'UTF-8'), '\\()');
        $font = $bold ? 'F2' : 'F1';
        $this->page .= "{$color} rg BT /{$font} {$size} Tf {$x} {$y} Td ({$s}) Tj ET\n";
    }

    // Rata kanan: lebar huruf Helvetica diperkirakan, tepat untuk angka
    private function right(float $x, float $y, string $s, int $size = 9, bool $bold = false): void
    {
        $width = 0;
        foreach (str_split($s) as $c) {
            $width += match (true) {
                ctype_digit($c) => 556, in_array($c, ['.', ',', ' ', '/', ':']) => 278, $c === '-' => 333,
                $c === '%' => 889, ctype_upper($c) => 690, default => 530,
            };
        }
        $this->text($x - $width * $size / 1000, $y, $s, $size, $bold);
    }

    private function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->page .= "{$x1} {$y1} m {$x2} {$y2} l S\n";
    }

    private function box(float $x, float $y, float $w, float $h): void
    {
        $this->page .= "{$x} {$y} {$w} {$h} re S\n";
    }

    private function fill(float $x, float $y, float $w, float $h, string $color = '1 0.95 0.5'): void
    {
        $this->page .= "{$color} rg {$x} {$y} {$w} {$h} re f\n";
    }

    // Rangkai halaman-halaman menjadi berkas PDF A4 melintang, tanpa pustaka tambahan
    private function build(array $pages): string
    {
        $kids = [];
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        foreach ($pages as $i => $content) {
            [$page, $stream] = [5 + $i * 2, 6 + $i * 2];
            $kids[] = "{$page} 0 R";
            $objects[$page] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$stream} 0 R >>";
            $objects[$stream] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $id => $o) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "{$id} 0 obj\n{$o}\nendobj\n";
        }
        $size = count($objects) + 1;
        $start = strlen($pdf);

        return $pdf."xref\n0 {$size}\n0000000000 65535 f \n{$offsets}trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF";
    }
}
