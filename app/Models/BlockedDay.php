<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use Illuminate\Database\Eloquent\Model;

class BlockedDay extends Model
{
    use BelongsToRestaurant;

    protected $fillable = ['restaurant_id', 'date', 'reason'];

    protected $casts = [
        'date' => 'date',
    ];
}
