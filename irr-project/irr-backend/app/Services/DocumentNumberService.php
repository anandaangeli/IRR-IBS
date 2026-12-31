<?php

namespace App\Services;

use App\Models\IrrDocument;
use App\Models\MasterPermit;

class DocumentNumberService
{
    /**
     * Nomor urut berikutnya: satu urutan bersama semua produk, reset tiap tahun.
     * Dokumen terhapus tetap dihitung (withTrashed) supaya nomornya tidak dipakai ulang.
     * Panggil di dalam DB::transaction; unique index (year, sequence_no) menjadi pengaman akhir.
     */
    public function next(MasterPermit $permit, int $month, int $year): array
    {
        $seq = (int) IrrDocument::withTrashed()->where('year', $year)->lockForUpdate()->max('sequence_no') + 1;

        return [$seq, sprintf('IRR/%s/%02d/%d/%04d', $permit->product_code, $month, $year, $seq)];
    }
}
