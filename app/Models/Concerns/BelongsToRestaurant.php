<?php

namespace App\Models\Concerns;

use App\Models\Restaurant;
use App\Models\Scopes\RestaurantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToRestaurant
{
    protected static function bootBelongsToRestaurant(): void
    {
        static::addGlobalScope(new RestaurantScope);

        static::creating(function ($model) {
            if ($model->restaurant_id === null) {
                if (Auth::check() && Auth::user()->restaurant_id !== null) {
                    $model->restaurant_id = Auth::user()->restaurant_id;
                } else {
                    $model->restaurant_id = Restaurant::defaultId();
                }
            }
        });
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
