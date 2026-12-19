<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Booking extends Model
{
    protected $fillable = [
        'starts_at', 'ends_at', 'party_size', 'name', 'phone',
        'status', 'deposit_required', 'deposit_paid', 'cancel_token',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'deposit_required' => 'boolean',
        'deposit_paid' => 'boolean',
    ];

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(DiningTable::class, 'booking_dining_table');
    }
}
