<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSizeMapping extends Model
{
    protected $table = 'product_size_mappings';

    protected $primaryKey = ['product_id', 'size_id'];

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'product_id',
        'size_id',
        'stock_quantity',
        'is_active',
    ];

    protected $casts = [
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'size_id', 'size_id');
    }
}
