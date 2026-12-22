<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Dokumen IRR; kolom info teknis/finansial/site disimpan sebagai JSON
class IrrDocument extends Model
{
    // Soft delete: dokumen terhapus otomatis tidak ikut di daftar, dashboard, dan laporan
    use SoftDeletes;

    protected $guarded = [];

    // Draft belum punya nomor resmi; tampilkan penanda sementara
    protected function documentNo(): Attribute
    {
        return Attribute::get(fn ($v, $a) => $v ?? 'Draft #'.($a['id'] ?? ''));
    }

    protected $casts = ['technical_info' => 'array', 'financial_info' => 'array', 'site_info' => 'array'];

    /**
     * Dokumen yang boleh dilihat user: pembuatnya, siapa pun yang pernah bertindak,
     * Checker di approval matrix permit itu setelah dokumen disubmit (bukan Draft),
     * dan Approver di matrix permit itu setelah dokumen mencapai tahap approval.
     */
    public function scopeInvolving(Builder $q, User $u): Builder
    {
        $cfg = fn (array $types) => ApprovalConfig::active()->where('nik', $u->nik)->whereIn('type', $types)->select('permit_id');

        return $q->where(fn ($w) => $w
            ->where('created_by', $u->id)
            ->orWhereHas('histories', fn ($h) => $h->where('user_id', $u->id))
            ->orWhere(fn ($x) => $x->where('status', '!=', 'DRAFT')->whereIn('permit_id', $cfg(['CHECKER1', 'CHECKER2'])))
            ->orWhere(fn ($x) => $x->whereIn('permit_id', $cfg(['APPROVAL']))
                ->where(fn ($y) => $y->whereIn('status', ['IN_APPROVAL', 'APPROVED'])->orWhere('rejected_from_stage', 'like', 'APPROVAL_LVL_%'))));
    }

    /** Pencarian daftar dokumen. $by: no | product | site; kosong = semuanya. */
    public function scopeSearch(Builder $q, ?string $term, ?string $by = null): Builder
    {
        if (($term = trim((string) $term)) === '') {
            return $q;
        }
        $like = "%{$term}%";
        $in = [
            'no' => fn ($w) => $w->orWhere('document_no', 'like', $like),
            'product' => fn ($w) => $w->orWhere('permit_id', 'like', $like)->orWhereHas('permit', fn ($p) => $p->where('permit_desc', 'like', $like)),
            'site' => fn ($w) => $w->orWhere('site_id', 'like', $like)->orWhereHas('site', fn ($s) => $s->where('site_name', 'like', $like)),
        ];

        return $q->where(function ($w) use ($in, $by) {
            foreach (isset($in[$by]) ? [$in[$by]] : $in as $add) {
                $add($w);
            }
        });
    }

    // Apakah user ini boleh melihat dokumen ini
    public function isInvolving(User $u): bool
    {
        return static::involving($u)->whereKey($this->id)->exists();
    }

    /** Data site yang dipakai dokumen: master site ditimpa salinan yang diedit BR. */
    public function siteData(): array
    {
        $master = $this->site?->only(['site_name', 'address', 'region', 'building_type', 'total_floor', 'building_tower_count']) ?? [];

        return array_merge($master, $this->site_info ?? []);
    }

    // Relasi: permit, site, pembuat, lampiran, riwayat approval, dan log audit
    public function permit() { return $this->belongsTo(MasterPermit::class, 'permit_id', 'permit_id'); }

    public function site() { return $this->belongsTo(MasterSite::class, 'site_id', 'site_id'); }

    public function creator() { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    public function attachments() { return $this->hasMany(IrrAttachment::class); }

    public function histories() { return $this->hasMany(IrrApprovalHistory::class)->orderBy('acted_at')->orderBy('id'); }

    public function logs() { return $this->hasMany(IrrActivityLog::class)->latest(); }
}
