<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('organization_settings') && ! Schema::hasColumn('organization_settings', 'ad_enabled')) {
            Schema::table('organization_settings', function (Blueprint $table) {
                $table->boolean('ad_enabled')->default(false)->after('voice_repeat_count');
                $table->string('ad_position', 16)->default('right')->after('ad_enabled');
                $table->unsignedTinyInteger('ad_area_percent')->default(50)->after('ad_position');
                $table->unsignedSmallInteger('ad_default_duration')->default(10)->after('ad_area_percent');
                $table->string('ad_media_fit', 16)->default('contain')->after('ad_default_duration');
                $table->string('ad_transition', 16)->default('fade')->after('ad_media_fit');
                $table->boolean('ad_video_audio_enabled')->default(false)->after('ad_transition');
            });
        }

        if (! Schema::hasTable('display_media')) {
            Schema::create('display_media', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->string('media_type', 16)->index();
                $table->string('file_path', 255);
                $table->unsignedSmallInteger('duration_seconds')->nullable();
                $table->unsignedInteger('display_order')->default(0)->index();
                $table->json('counter_scope')->nullable();
                $table->date('start_date')->nullable()->index();
                $table->date('end_date')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['is_active', 'display_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('display_media');

        if (Schema::hasTable('organization_settings') && Schema::hasColumn('organization_settings', 'ad_enabled')) {
            Schema::table('organization_settings', function (Blueprint $table) {
                $table->dropColumn([
                    'ad_enabled',
                    'ad_position',
                    'ad_area_percent',
                    'ad_default_duration',
                    'ad_media_fit',
                    'ad_transition',
                    'ad_video_audio_enabled',
                ]);
            });
        }
    }
};
