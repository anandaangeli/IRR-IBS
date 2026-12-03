<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Dokumen IRR; kolom info teknis/finansial/site disimpan sebagai JSON
class IrrDocument extends Model
{
    // Soft delete: dokumen terhapus otomatis tidak ikut di daftar, dashboard, dan laporan
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['technical_info' => 'array', 'financial_info' => 'array', 'site_info' => 'array'];

    /**
     * Dokumen yang boleh dilihat user: pembuatnya, siapa pun yang pernah bertindak,
     * Checker/CC di approval matrix permit itu setelah dokumen disubmit (bukan Draft),
     * dan Approver di matrix permit itu setelah dokumen mencapai tahap approval.
     */
    public function scopeInvolving(Builder $q, User $u): Builder
    {
        $cfg = fn (array $types) => ApprovalConfig::active()->where('nik', $u->nik)->whereIn('type', $types)->select('permit_id');

        return $q->where(fn ($w) => $w
            ->where('created_by', $u->id)
            ->orWhereHas('histories', fn ($h) => $h->where('user_id', $u->id))
            ->orWhere(fn ($x) => $x->where('status', '!=', 'DRAFT')->whereIn('permit_id', $cfg(['CHECKER1', 'CHECKER2', 'CC'])))
            ->orWhere(fn ($x) => $x->whereIn('permit_id', $cfg(['APPROVAL']))
                ->where(fn ($y) => $y->whereIn('status', ['IN_APPROVAL', 'APPROVED'])->orWhere('rejected_from_stage', 'like', 'APPROVAL_LVL_%'))));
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

    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function attachments() { return $this->hasMany(IrrAttachment::class); }

    public function histories() { return $this->hasMany(IrrApprovalHistory::class)->orderBy('acted_at')->orderBy('id'); }

    public function logs() { return $this->hasMany(IrrActivityLog::class)->latest(); }
}
