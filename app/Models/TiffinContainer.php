<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TiffinContainer extends Model
{
    protected $fillable = ['code', 'current_order_id', 'status', 'tier_count', 'notes'];

    public function currentOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'current_order_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(TiffinMovement::class);
    }
}
