<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pengaturan sistem berbentuk key-value (mis. workflow_type)
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    /** Mode alur setelah reject approver: 1 = lanjut di level penolak, 2 = ulang dari level 1. */
    public static function workflowType(): int
    {
        return (int) (static::find('workflow_type')?->value ?? 1);
    }
}
