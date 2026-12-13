<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSize extends Model
{
    protected $table = 'product_sizes';

    protected $primaryKey = 'size_id';

    protected $fillable = [
        'size_name',
        'size_type',
    ];

    public function mappings(): HasMany
    {
        return $this->hasMany(ProductSizeMapping::class, 'size_id', 'size_id');
    }
}
