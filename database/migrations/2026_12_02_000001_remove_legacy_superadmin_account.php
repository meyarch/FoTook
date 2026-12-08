<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'superadmin@fotook.test')
            ->where('role', 'admin')
            ->delete();
    }

    public function down(): void
    {
        // The removed demo account is not recreated on rollback.
    }
};
