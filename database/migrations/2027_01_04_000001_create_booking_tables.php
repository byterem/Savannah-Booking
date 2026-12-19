<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedSmallInteger('seats');
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->timestampTz('starts_at')->index();
            $t->timestampTz('ends_at');
            $t->unsignedSmallInteger('party_size');
            $t->string('name');
            $t->string('phone');
            $t->string('status')->default('pending'); // pending, confirmed, cancelled
            $t->boolean('deposit_required')->default(false);
            $t->boolean('deposit_paid')->default(false);
            $t->string('cancel_token', 64)->unique();
            $t->timestamps();
        });

        Schema::create('booking_dining_table', function (Blueprint $t) {
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $t->primary(['booking_id', 'dining_table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_dining_table');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('dining_tables');
    }
};
