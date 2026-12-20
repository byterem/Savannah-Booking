<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class RestaurantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        if ($user->role === 'platform_admin') {
            return;
        }

        if ($user->restaurant_id !== null) {
            $builder->where($model->getTable().'.restaurant_id', $user->restaurant_id);
        }
    }
}
