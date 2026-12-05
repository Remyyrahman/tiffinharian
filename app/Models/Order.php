<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'package_id', 'delivery_zone_id', 'customer_name', 'phone', 'address',
        'google_maps_url', 'latitude', 'longitude', 'meal_shift', 'start_date', 'end_date', 'subtotal_cents',
        'delivery_fee_cents', 'total_cents', 'status', 'payment_status', 'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tiffinMovements(): HasMany
    {
        return $this->hasMany(TiffinMovement::class);
    }

    public function getTotalAttribute(): string
    {
        return 'RM'.number_format($this->total_cents / 100, 2);
    }
}
