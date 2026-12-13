<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class League extends Model
{
    protected $table = 'leagues';

    protected $primaryKey = 'league_id';

    protected $fillable = [
        'league_name',
        'country',
        'logo_url',
        'type',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'league_id', 'league_id');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'league_id', 'league_id');
    }
}
