<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            foreach (['bank_name', 'bank_account_number', 'bank_account_name'] as $column) {
                if (! Schema::hasColumn('photographer_profiles', $column)) {
                    $table->string($column)->nullable();
                }
            }
            if (! Schema::hasColumn('photographer_profiles', 'bank_phone')) {
                $table->string('bank_phone', 32)->nullable();
            }
        });

        Schema::table('complaints', function (Blueprint $table): void {
            foreach (['refund_bank_name', 'refund_account_number', 'refund_account_name'] as $column) {
                if (! Schema::hasColumn('complaints', $column)) {
                    $table->string($column)->nullable();
                }
            }
            if (! Schema::hasColumn('complaints', 'refund_phone')) {
                $table->string('refund_phone', 32)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->dropColumn(['bank_name', 'bank_account_number', 'bank_account_name', 'bank_phone']);
        });
        Schema::table('complaints', function (Blueprint $table): void {
            $table->dropColumn(['refund_bank_name', 'refund_account_number', 'refund_account_name', 'refund_phone']);
        });
    }
};
