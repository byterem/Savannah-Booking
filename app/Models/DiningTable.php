<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DiningTable extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['restaurant_id', 'name', 'seats'];

    public function bookings(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class, 'booking_dining_table');
    }
}
