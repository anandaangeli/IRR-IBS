<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IrrActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];

    public function document() { return $this->belongsTo(IrrDocument::class, 'irr_document_id'); }
}
