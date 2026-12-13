<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $table = 'product_images';

    protected $primaryKey = 'image_id';

    protected $fillable = [
        'product_id',
        'image_url',
        'is_main',
    ];

    public function getImageUrlAttribute(): string
    {
        $imageUrl = $this->attributes['image_url'] ?? '';

        if ($imageUrl === '' || str_starts_with($imageUrl, 'http://') || str_starts_with($imageUrl, 'https://') || str_starts_with($imageUrl, '/')) {
            return $imageUrl;
        }

        return asset('storage/'.ltrim($imageUrl, '/'));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
