<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->string('availability_mode')->default('always');
            $table->json('weekly_schedule')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->dropColumn(['availability_mode', 'weekly_schedule']);
        });
    }
};
