<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentFilterTest extends TestCase
{
    use RefreshDatabase;

    // Filter tahun menyaring daftar, dan pilihannya hanya tahun yang ada dokumennya
    public function test_filter_by_year(): void
    {
        $this->seed(DatabaseSeeder::class);
        $br = User::where('nik', '111001')->first();
        foreach ([2025, 2026] as $year) {
            IrrDocument::create(['document_no' => "IRR/IBC/07/{$year}/0001", 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'month' => 7, 'year' => $year, 'sequence_no' => 1, 'created_by' => $br->id]);
        }

        $this->actingAs($br)->get('/documents?year=2025')->assertInertia(fn ($p) => $p
            ->has('docs.data', 1)->where('docs.data.0.year', 2025)
            ->where('years', [2026, 2025])->where('filters.year', '2025'));
        $this->get('/documents')->assertInertia(fn ($p) => $p->has('docs.data', 2));
    }
}
