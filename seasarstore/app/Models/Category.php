<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $table = 'categories';

    protected $primaryKey = 'category_id';

    protected $fillable = [
        'category_name',
        'description',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }

    /**
     * @return list<string>
     */
    public function sizeTypes(): array
    {
        $name = Str::ascii(Str::lower($this->category_name));

        if (Str::contains($name, ['giay', 'shoe'])) {
            return ['Shoes'];
        }

        if (Str::contains($name, ['ao', 'quan', 'clothing', 'apparel', 'jersey'])) {
            return ['Clothing', 'Kids'];
        }

        return ['Free'];
    }
}
