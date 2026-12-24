<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    // Only the created date is saved. No phone numbers and no message text.
    public const UPDATED_AT = null;

    protected $fillable = [
        'booking_id',
        'type',
        'status',
        'provider_message_id',
        'error_code',
        'error_detail',
    ];

    protected $casts = [
        'booking_id' => 'integer',
        'created_at' => 'datetime',
    ];
}
