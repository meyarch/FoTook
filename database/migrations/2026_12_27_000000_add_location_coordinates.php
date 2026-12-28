<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->string('location_name')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('coverage_radius_km')->default(30);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->decimal('session_latitude', 10, 7)->nullable();
            $table->decimal('session_longitude', 10, 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['session_latitude', 'session_longitude']);
        });

        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->dropColumn(['location_name', 'latitude', 'longitude', 'coverage_radius_km']);
        });
    }
};
