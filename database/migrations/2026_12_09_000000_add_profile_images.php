<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_url')->nullable();
        });

        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->string('banner_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->dropColumn('banner_url');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('avatar_url');
        });
    }
};
