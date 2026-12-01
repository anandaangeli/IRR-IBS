<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPermit extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'type_workflow' => 'integer'];

    public function approvalConfigs() { return $this->hasMany(ApprovalConfig::class, 'permit_id', 'permit_id'); }
}
