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
            return $this->placeholderCoverUrl();
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://'])) {
            return $this->cover_image;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    public function placeholderCoverUrl(): string
    {
        $cuisine = strtolower((string) $this->cuisine);

        return match (true) {
            str_contains($cuisine, 'grill'), str_contains($cuisine, 'steak') => 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'swahili'), str_contains($cuisine, 'curry'), str_contains($cuisine, 'indian') => 'https://images.unsplash.com/photo-1565557623262-b51c2513a641?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'veg'), str_contains($cuisine, 'salad') => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'japan'), str_contains($cuisine, 'sushi'), str_contains($cuisine, 'ramen') => 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'italian'), str_contains($cuisine, 'pizza'), str_contains($cuisine, 'pasta') => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'cafe'), str_contains($cuisine, 'coffee'), str_contains($cuisine, 'bistro') => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1200&q=80',
            str_contains($cuisine, 'seafood'), str_contains($cuisine, 'fish') => 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1200&q=80',
            default => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80',
        };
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
