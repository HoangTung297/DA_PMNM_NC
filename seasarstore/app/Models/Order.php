<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'Pending' => 'Chờ xác nhận',
        'Confirmed' => 'Đã xác nhận',
        'Shipping' => 'Đang giao hàng',
        'Completed' => 'Hoàn thành',
        'Cancelled' => 'Đã hủy',
    ];

    public const TRANSITIONS = [
        'Pending' => ['Confirmed', 'Cancelled'],
        'Confirmed' => ['Shipping', 'Cancelled'],
        'Shipping' => ['Completed'],
        'Completed' => [],
        'Cancelled' => [],
    ];

    protected $table = 'orders';

    protected $primaryKey = 'order_id';

    protected $fillable = [
        'customer_id',
        'order_date',
        'status',
        'receiver_name',
        'receiver_phone',
        'shipping_address',
        'payment_method',
        'note',
        'shipping_fee',
        'discount_amount',
        'total_price',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->order_number ??= static::generateOrderNumber();
        });
    }

    protected $casts = [
        'shipping_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_price' => 'decimal:2',
        'order_date' => 'datetime',
    ];

    public static function generateOrderNumber(): string
    {
        do {
            $orderNumber = (string) random_int(100000, 999999);
        } while (static::query()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'order_id', 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id', 'order_id')->oldest('created_at');
    }
}
