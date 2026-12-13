<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    protected $table = 'otps';

    protected $primaryKey = 'otp_id';

    protected $fillable = [
        'email',
        'otp_code',
        'otp_hash',
        'purpose',
        'expiry_time',
        'is_used',
        'failed_attempts',
        'created_date',
    ];

    protected $casts = [
        'expiry_time' => 'datetime',
        'is_used' => 'boolean',
        'created_date' => 'datetime',
    ];
}
