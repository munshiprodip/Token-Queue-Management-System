<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tq_issuers', function (Blueprint $table) {
            $table->time('token_cutoff_time')->default('06:00:00')->after('is_active');
            $table->time('work_start_time')->nullable()->after('token_cutoff_time');
            $table->time('work_end_time')->nullable()->after('work_start_time');
            $table->boolean('is_24_hours')->default(false)->after('work_end_time');
        });
    }

    public function down(): void
    {
        Schema::table('tq_issuers', function (Blueprint $table) {
            $table->dropColumn([
                'token_cutoff_time',
                'work_start_time',
                'work_end_time',
                'is_24_hours',
            ]);
        });
    }
};
