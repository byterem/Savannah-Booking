<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_hours', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('day_of_week')->unique(); // 0 = Sunday ... 6 = Saturday
            $t->string('opens', 5)->nullable();              // HH:MM
            $t->string('closes', 5)->nullable();             // HH:MM
            $t->boolean('is_closed')->default(false);
            $t->timestamps();
        });

        // Current hours: Tuesday to Sunday 11:00 to 22:00, closed Monday.
        $now = now();
        $rows = [];
        foreach ([0, 1, 2, 3, 4, 5, 6] as $day) {
            $closed = $day === 1;
            $rows[] = [
                'day_of_week' => $day,
                'opens' => $closed ? null : '11:00',
                'closes' => $closed ? null : '22:00',
                'is_closed' => $closed,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('opening_hours')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_hours');
    }
};
