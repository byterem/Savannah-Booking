<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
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
        // Guest details are stored encrypted in the database.
        'name' => 'encrypted',
        'phone' => 'encrypted',
    ];

    /**
     * The raw cancel token for the link sent to the diner. Kept in memory only, never saved.
     */
    public ?string $plainCancelToken = null;

    public static function hashCancelToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByCancelToken(string $token): self
    {
        return static::where('cancel_token', static::hashCancelToken($token))->firstOrFail();
    }

    /** Only the sha256 hash of the cancel token is stored in the database. */
    protected function cancelToken(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => static::hashCancelToken($value),
        );
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(DiningTable::class, 'booking_dining_table');
    }
}
