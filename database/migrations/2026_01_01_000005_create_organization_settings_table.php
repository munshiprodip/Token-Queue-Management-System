<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->string('organization_name', 200);
            $table->string('logo_path', 255)->nullable();
            $table->string('subtitle', 200)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });

        $now = now('UTC');
        DB::table('organization_settings')->insert([
            'organization_name' => (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital'),
            'logo_path' => null,
            'subtitle' => null,
            'address' => null,
            'website' => null,
            'phone' => null,
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
    }
};
