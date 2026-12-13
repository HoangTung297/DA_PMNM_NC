<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $table = 'customers';

    protected $primaryKey = 'customer_id';

    protected $fillable = [
        'account_id',
        'full_name',
        'address',
        'phone',
        'email',
        'password',
        'register_date',
        'status',
        'last_login',
    ];

    protected $casts = [
        'status' => 'boolean',
        'register_date' => 'datetime',
        'last_login' => 'datetime',
    ];

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class, 'customer_id', 'customer_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id', 'customer_id');
    }
}
