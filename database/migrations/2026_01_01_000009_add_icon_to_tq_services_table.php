<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tq_services', function (Blueprint $table) {
            $table->string('icon', 40)->nullable()->after('token_prefix');
        });
    }

    public function down(): void
    {
        Schema::table('tq_services', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
