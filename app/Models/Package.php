<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price_cents', 'servings', 'includes', 'is_featured', 'is_active', 'sort_order'];

    protected $casts = [
        'includes' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getPriceAttribute(): string
    {
        return 'RM'.number_format($this->price_cents / 100, 0);
    }
}
