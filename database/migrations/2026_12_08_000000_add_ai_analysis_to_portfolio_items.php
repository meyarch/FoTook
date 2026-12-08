<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->string('detected_subject')->nullable();
            $table->float('subject_confidence')->nullable();
            $table->string('mood_label')->nullable();
            $table->jsonb('color_profile')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            DB::statement('ALTER TABLE portfolio_items ADD COLUMN embedding vector(512) NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE portfolio_items DROP COLUMN IF EXISTS embedding');
        }

        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->dropColumn(['detected_subject', 'subject_confidence', 'mood_label', 'color_profile']);
        });
    }
};
