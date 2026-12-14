<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Master jenis izin/produk; type_workflow menentukan alur persetujuannya
class MasterPermit extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'type_workflow' => 'integer'];

    // Relasi: baris approval matrix milik produk ini
    public function approvalConfigs() { return $this->hasMany(ApprovalConfig::class, 'permit_id', 'permit_id'); }
}
