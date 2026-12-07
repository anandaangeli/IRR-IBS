<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Riwayat setiap keputusan approval (approve/reject) pada dokumen
class IrrApprovalHistory extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['acted_at' => 'datetime'];

    public function document() { return $this->belongsTo(IrrDocument::class, 'irr_document_id'); }

    public function user() { return $this->belongsTo(User::class); }
}
