<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TiffinMovement extends Model
{
    protected $fillable = ['tiffin_container_id', 'order_id', 'action', 'moved_at', 'notes'];

    protected $casts = ['moved_at' => 'datetime'];

    public function container(): BelongsTo
    {
        return $this->belongsTo(TiffinContainer::class, 'tiffin_container_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
