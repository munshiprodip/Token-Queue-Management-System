<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_settings', function (Blueprint $table) {
            $table->boolean('voice_enabled')->default(true)->after('phone');
            $table->string('voice_name', 150)->nullable()->after('voice_enabled');
            $table->decimal('voice_rate', 3, 2)->default(0.90)->after('voice_name');
            $table->decimal('voice_pitch', 3, 2)->default(1.00)->after('voice_rate');
            $table->unsignedTinyInteger('voice_volume')->default(100)->after('voice_pitch');
            $table->unsignedTinyInteger('voice_repeat_count')->default(1)->after('voice_volume');
        });
    }

    public function down(): void
    {
        Schema::table('organization_settings', function (Blueprint $table) {
            $table->dropColumn([
                'voice_enabled',
                'voice_name',
                'voice_rate',
                'voice_pitch',
                'voice_volume',
                'voice_repeat_count',
            ]);
        });
    }
};
