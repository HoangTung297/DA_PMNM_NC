<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $primaryKey = 'setting_id';

    protected $fillable = [
        'store_name',
        'store_email',
        'currency',
        'shipping_fee',
        'created_date',
    ];

    protected $casts = [
        'shipping_fee' => 'decimal:2',
        'created_date' => 'datetime',
    ];
}
