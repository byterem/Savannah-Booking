<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cipher text is much longer than the old plain text, so use text columns.
        Schema::table('bookings', function (Blueprint $t) {
            $t->text('name')->change();
            $t->text('phone')->change();
        });

        DB::table('bookings')->orderBy('id')->select('id', 'name', 'phone')->chunkById(100, function ($bookings) {
            foreach ($bookings as $booking) {
                DB::table('bookings')->where('id', $booking->id)->update([
                    'name' => $this->encryptIfNeeded($booking->name),
                    'phone' => $this->encryptIfNeeded($booking->phone),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Decrypt the rows first, so the plain text fits back in the string columns.
        DB::table('bookings')->orderBy('id')->select('id', 'name', 'phone')->chunkById(100, function ($bookings) {
            foreach ($bookings as $booking) {
                DB::table('bookings')->where('id', $booking->id)->update([
                    'name' => $this->decryptIfNeeded($booking->name),
                    'phone' => $this->decryptIfNeeded($booking->phone),
                ]);
            }
        });

        Schema::table('bookings', function (Blueprint $t) {
            $t->string('name')->change();
            $t->string('phone')->change();
        });
    }

    private function encryptIfNeeded(string $value): string
    {
        try {
            Crypt::decryptString($value);

            return $value; // Already encrypted.
        } catch (Throwable) {
            // Same format as Laravel's "encrypted" cast.
            return Crypt::encryptString($value);
        }
    }

    private function decryptIfNeeded(string $value): string
    {
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value; // Already plain text.
        }
    }
};
