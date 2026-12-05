<?php

namespace App\Models;

use Carbon\Carbon;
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

    public static function serviceEndDate(Carbon $startDate, int $serviceDays = 5): Carbon
    {
        $endDate = $startDate->copy();
        $countedServiceDays = 1;

        while ($countedServiceDays < $serviceDays) {
            $endDate->addDay();

            if (self::isServiceDay($endDate)) {
                $countedServiceDays++;
            }
        }

        return $endDate;
    }

    public function coversServiceDate(Carbon $serviceDate, int $serviceDayLimit = 5): bool
    {
        if ($this->end_date === null) {
            return true;
        }

        $date = $this->start_date->copy();
        $countedServiceDays = 0;

        while ($date->lte($serviceDate) && $countedServiceDays < $serviceDayLimit) {
            if (self::isServiceDay($date)) {
                $countedServiceDays++;

                if ($date->isSameDay($serviceDate)) {
                    return true;
                }
            }

            $date->addDay();
        }

        return false;
    }

    private static function isServiceDay(Carbon $date): bool
    {
        return ! $date->isWeekend()
            && ! MenuDay::whereDate('service_date', $date)->where('is_closed', true)->exists();
    }

    public function getTotalAttribute(): string
    {
        return 'RM'.number_format($this->total_cents / 100, 2);
    }
}
