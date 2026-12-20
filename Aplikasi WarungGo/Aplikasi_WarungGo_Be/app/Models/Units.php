<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Units extends Model
{
    protected $fillable = [
        'name',
        'symbol',
        'is_decimal',
    ];

    protected $casts = [
    'is_decimal' => 'boolean',
    ];

    // Relationships
    public function products()
    {
        return $this->hasMany(Product::class, 'unit_id');
    }
}
