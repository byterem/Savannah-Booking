<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            // Where the booking came from: online (diner form) or staff (added by hand).
            $t->string('source')->default('online');
            // Optional special requests. Stored encrypted, so the column is text.
            $t->text('special_requests')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn(['source', 'special_requests']);
        });
    }
};
