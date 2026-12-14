<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

// Ambil data site dari API hot pipeline (sumber site IRR New dan Renewal), pakai Bearer token
class HotPipelineService
{
    // Kode tipe gedung dari API => label yang dipakai di form
    private const TYPES = ['OFC' => 'Office', 'APT' => 'Apartment', 'MLL' => 'Mall', 'HTL' => 'Hotel', 'HPL' => 'Hospital', 'UNY' => 'University'];

    // Cari site berdasarkan Site ID atau nama, hasilnya sudah sesuai kolom master_sites
    public function search(string $q, int $limit = 10): array
    {
        $cfg = config('services.hot_pipeline');
        if (! $cfg['token']) {
            throw new RuntimeException('Token API hot pipeline belum diisi (HOT_PIPELINE_TOKEN).');
        }

        try {
            $res = Http::withToken($cfg['token'])->acceptJson()->timeout(10)
                ->get(rtrim($cfg['base_url'], '/').'/hot-pipeline', ['search' => $q, 'per_page' => $limit]);
        } catch (\Throwable $e) {
            Log::error('Hot pipeline gagal tersambung: '.$e->getMessage());
            throw new RuntimeException('Tidak bisa menghubungi API hot pipeline.');
        }

        if (! $res->successful()) {
            Log::error('Hot pipeline menolak permintaan', ['http' => $res->status(), 'message' => $res->json('message')]);
            throw new RuntimeException('API hot pipeline menolak permintaan (HTTP '.$res->status().').');
        }

        return collect($res->json('data.data', []))->map(fn ($s) => $this->map($s))->values()->all();
    }

    // Ambil satu site dengan Site ID yang sama persis, null jika tidak ada
    public function find(string $siteId): ?array
    {
        foreach ($this->search($siteId, 20) as $s) {
            if (strcasecmp($s['site_id'], $siteId) === 0) {
                return $s;
            }
        }

        return null;
    }

    // Ubah data API ke kolom site IRR; area dikosongkan karena API hanya memberi ID provinsi/kota
    private function map(array $s): array
    {
        $type = $s['type_site'] ?? null;

        return [
            'site_id' => (string) ($s['site_id'] ?? ''),
            'site_name' => $s['site_name'] ?? null,
            'address' => $s['address'] ?? null,
            'region' => null,
            'building_type' => $type ? (self::TYPES[$type] ?? $type) : null,
            'total_floor' => $s['total_floor_building'] ?? null,
            'building_tower_count' => $s['total_building'] ?? null,
        ];
    }
}
