<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('photographer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('photographer_name');
            $table->string('admin_name')->nullable();
            $table->string('action')->index();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->index();
        });

        DB::table('photographer_verifications')->whereIn('status', ['approved', 'rejected'])
            ->orderBy('id')->chunkById(200, function ($verifications): void {
                $names = DB::table('users')->whereIn('id', $verifications->pluck('photographer_id')->merge($verifications->pluck('reviewed_by'))->filter()->unique())
                    ->pluck('name', 'id');
                foreach ($verifications as $verification) {
                    DB::table('verification_logs')->insert([
                        'photographer_id' => $verification->photographer_id,
                        'admin_id' => $verification->reviewed_by,
                        'photographer_name' => $names[$verification->photographer_id] ?? 'Unknown photographer',
                        'admin_name' => $names[$verification->reviewed_by] ?? null,
                        'action' => $verification->status,
                        'note' => $verification->review_notes,
                        'created_at' => $verification->reviewed_at ?? $verification->updated_at ?? $verification->created_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_logs');
    }
};
