<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Existing links keep working: the diner still sends the raw token, and we hash it to match.
        DB::table('bookings')->orderBy('id')->select('id', 'cancel_token')->chunkById(100, function ($bookings) {
            foreach ($bookings as $booking) {
                if (! preg_match('/^[0-9a-f]{64}$/', $booking->cancel_token)) {
                    DB::table('bookings')->where('id', $booking->id)->update([
                        'cancel_token' => hash('sha256', $booking->cancel_token),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // A hash cannot be reversed, so the old raw tokens cannot be restored.
    }
};
