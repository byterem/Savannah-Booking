<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            // Guest agreed to a WhatsApp reminder.
            $t->boolean('reminder_consent')->default(false);
            // Set when the reminder is queued, so each booking gets one reminder.
            $t->timestampTz('reminded_at')->nullable();
            // Hash of the second token, used in the reminder link. The raw token is never stored.
            $t->string('reminder_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn(['reminder_consent', 'reminded_at', 'reminder_token']);
        });
    }
};
