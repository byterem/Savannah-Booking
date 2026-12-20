<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->string('cuisine', 80)->index();
            $table->string('area', 80)->index();
            $table->string('address', 200)->nullable();
            $table->unsignedTinyInteger('price_range')->default(2);
            $table->text('about')->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->text('owner_whatsapp')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('restaurant_id')->nullable()->after('role')->constrained('restaurants')->nullOnDelete();
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->index('restaurant_id');
        });

        foreach (['dining_tables', 'bookings', 'opening_hours', 'blocked_days'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('restaurant_id')->nullable()->after('id');
            });
        }

        $now = now();
        $savannahId = DB::table('restaurants')->insertGetId([
            'name' => 'Savannah Grill',
            'slug' => 'savannah-grill',
            'cuisine' => 'Grill & Steakhouse',
            'area' => 'Westlands',
            'address' => 'Westlands, Nairobi',
            'price_range' => 3,
            'about' => 'Flame-grilled Kenyan cuts and warm hospitality in the heart of Westlands.',
            'cover_image' => null,
            'owner_whatsapp' => null,
            'is_published' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (['dining_tables', 'bookings', 'opening_hours', 'blocked_days'] as $tableName) {
            DB::table($tableName)->whereNull('restaurant_id')->update(['restaurant_id' => $savannahId]);
        }

        DB::table('users')
            ->whereNull('restaurant_id')
            ->where('role', '!=', 'platform_admin')
            ->update(['restaurant_id' => $savannahId]);

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_id')->nullable(false)->change();
            $table->foreign('restaurant_id')->references('id')->on('restaurants')->cascadeOnDelete();
            $table->index('restaurant_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_id')->nullable(false)->change();
            $table->foreign('restaurant_id')->references('id')->on('restaurants')->cascadeOnDelete();
            $table->index(['restaurant_id', 'starts_at']);
        });

        Schema::table('opening_hours', function (Blueprint $table) {
            $table->dropUnique(['day_of_week']);
            $table->unsignedBigInteger('restaurant_id')->nullable(false)->change();
            $table->foreign('restaurant_id')->references('id')->on('restaurants')->cascadeOnDelete();
            $table->unique(['restaurant_id', 'day_of_week']);
        });

        Schema::table('blocked_days', function (Blueprint $table) {
            $table->dropUnique(['date']);
            $table->unsignedBigInteger('restaurant_id')->nullable(false)->change();
            $table->foreign('restaurant_id')->references('id')->on('restaurants')->cascadeOnDelete();
            $table->unique(['restaurant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('blocked_days', function (Blueprint $table) {
            $table->dropUnique(['restaurant_id', 'date']);
            $table->dropForeign(['restaurant_id']);
            $table->dropColumn('restaurant_id');
            $table->unique(['date']);
        });

        Schema::table('opening_hours', function (Blueprint $table) {
            $table->dropUnique(['restaurant_id', 'day_of_week']);
            $table->dropForeign(['restaurant_id']);
            $table->dropColumn('restaurant_id');
            $table->unique(['day_of_week']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id', 'starts_at']);
            $table->dropForeign(['restaurant_id']);
            $table->dropColumn('restaurant_id');
        });

        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id']);
            $table->dropForeign(['restaurant_id']);
            $table->dropColumn('restaurant_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id']);
            $table->dropForeign(['restaurant_id']);
            $table->dropColumn(['restaurant_id', 'must_change_password']);
        });

        Schema::dropIfExists('restaurants');
    }
};
