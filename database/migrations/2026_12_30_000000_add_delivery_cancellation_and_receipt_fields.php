<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->text('delivery_link')->nullable();
            $table->string('cancelled_by', 32)->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->string('cancellation_status', 32)->nullable();
            $table->string('refund_status', 32)->nullable();
            $table->decimal('refund_amount', 10, 2)->default(0);
            $table->decimal('cancellation_fee', 10, 2)->default(0);
            $table->decimal('photographer_comp_amount', 10, 2)->default(0);
            $table->decimal('platform_fee_amount', 10, 2)->default(0);
            $table->string('refund_bank_name')->nullable();
            $table->string('refund_account_number')->nullable();
            $table->string('refund_account_name')->nullable();
            $table->string('refund_phone', 32)->nullable();
            $table->text('refund_receipt_path')->nullable();
            $table->timestampTz('refunded_at')->nullable();
            $table->text('payout_receipt_path')->nullable();
            $table->timestampTz('payout_paid_at')->nullable();
        });

        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->unsignedInteger('cancellation_strikes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'delivery_link', 'cancelled_by', 'cancel_reason', 'cancelled_at', 'cancellation_status', 'refund_status',
                'refund_amount', 'cancellation_fee', 'photographer_comp_amount', 'platform_fee_amount', 'refund_bank_name',
                'refund_account_number', 'refund_account_name', 'refund_phone', 'refund_receipt_path', 'refunded_at',
                'payout_receipt_path', 'payout_paid_at',
            ]);
        });

        Schema::table('photographer_profiles', function (Blueprint $table): void {
            $table->dropColumn('cancellation_strikes');
        });
    }
};
