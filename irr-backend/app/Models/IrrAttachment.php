<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Lampiran dokumen; is_current menandai versi berkas yang berlaku
class IrrAttachment extends Model
{
    protected $guarded = [];

    protected $casts = ['is_current' => 'boolean'];

    // Relasi ke dokumen induk
    public function document() { return $this->belongsTo(IrrDocument::class, 'irr_document_id'); }

    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by')->withTrashed(); }
}
