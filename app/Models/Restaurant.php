<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Restaurant extends Model
{
    public const RESERVED_SLUGS = ['owner', 'login', 'admin', 'book', 'r', 'booking', 'logout', 'sitemap', 'password'];

    protected $fillable = [
        'name',
        'slug',
        'cuisine',
        'area',
        'address',
        'price_range',
        'about',
        'cover_image',
        'owner_whatsapp',
        'is_published',
    ];

    protected $casts = [
        'price_range' => 'integer',
        'is_published' => 'boolean',
        'owner_whatsapp' => 'encrypted',
    ];

    public static function defaultId(): ?int
    {
        return static::query()->orderBy('id')->value('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(DiningTable::class)->withoutGlobalScopes();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->withoutGlobalScopes();
    }

    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class)->withoutGlobalScopes();
    }

    public function blockedDays(): HasMany
    {
        return $this->hasMany(BlockedDay::class)->withoutGlobalScopes();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function priceLabel(): string
    {
        return str_repeat('KES ', 0).str_repeat('$', max(1, min(4, (int) $this->price_range)));
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://'])) {
            return $this->cover_image;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    public function isOpenToday(): bool
    {
        $now = now('Africa/Nairobi');
        $hour = $this->relationLoaded('openingHours')
            ? $this->openingHours->firstWhere('day_of_week', $now->dayOfWeek)
            : $this->openingHours()->where('day_of_week', $now->dayOfWeek)->first();

        if (! $hour || ! $hour->isOpen()) {
            return false;
        }

        $current = $now->format('H:i');

        return $current >= $hour->opens && $current < $hour->closes;
    }

    public function hoursSummary(): string
    {
        $rows = $this->relationLoaded('openingHours')
            ? $this->openingHours
            : $this->openingHours()->get();

        return OpeningHour::formatSummary($rows);
    }
}
