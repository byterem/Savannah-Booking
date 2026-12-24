<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            // sms, whatsapp or none. Existing agreed ticks become WhatsApp.
            $t->string('reminder_channel', 10)->default('none');
        });

        DB::table('bookings')
            ->where('reminder_consent', true)
            ->update(['reminder_channel' => 'whatsapp']);

        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn('reminder_consent');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->boolean('reminder_consent')->default(false);
        });

        DB::table('bookings')
            ->whereIn('reminder_channel', ['whatsapp', 'sms'])
            ->update(['reminder_consent' => true]);

        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn('reminder_channel');
        });
    }
};
