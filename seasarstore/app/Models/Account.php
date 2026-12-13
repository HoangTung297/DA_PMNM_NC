<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Authenticatable
{
    protected $table = 'accounts';

    protected $primaryKey = 'account_id';

    protected $fillable = [
        'username',
        'full_name',
        'password',
        'email',
        'phone',
        'created_date',
        'status',
        'last_login',
        'is_super_admin',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_super_admin' => 'boolean',
        'created_date' => 'datetime',
        'last_login' => 'datetime',
    ];

    public function isAdmin(): bool
    {
        return $this->is_super_admin && $this->status;
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'account_id', 'account_id');
    }

    public function orders(): HasManyThrough
    {
        return $this->hasManyThrough(
            Order::class,
            Customer::class,
            'account_id',
            'customer_id',
            'account_id',
            'customer_id',
        );
    }
}
