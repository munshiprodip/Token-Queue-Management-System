<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $issuerUserIds = DB::table('users')
            ->where('role', 'ISSUER')
            ->pluck('id')
            ->all();

        if ($issuerUserIds !== []) {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->whereIn('user_id', $issuerUserIds)
                    ->delete();
            }

            DB::table('users')
                ->whereIn('id', $issuerUserIds)
                ->update([
                    'is_active' => false,
                    'issuer_id' => null,
                    'remember_token' => null,
                    'updated_at' => now(),
                ]);
        }

        DB::table('users')
            ->whereNotNull('issuer_id')
            ->update(['issuer_id' => null]);
    }

    public function down(): void
    {
        // Intentionally non-destructive: obsolete Token Issuer accounts remain deactivated.
    }
};
