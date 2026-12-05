<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuDay extends Model
{
    protected $fillable = ['service_date', 'main_dish', 'side_dish', 'vegetable_dish', 'dessert', 'is_closed', 'notes'];

    protected $casts = [
        'service_date' => 'date',
        'is_closed' => 'boolean',
    ];
}
