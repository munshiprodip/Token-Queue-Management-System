<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tq_service_token_resets')) {
            Schema::create('tq_service_token_resets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('tq_services')->restrictOnDelete();
                $table->date('token_date');
                $table->string('reset_type', 32);
                $table->unsignedInteger('previous_sequence')->default(0);
                $table->unsignedInteger('new_sequence')->default(0);
                $table->unsignedInteger('affected_tokens_count')->default(0);
                $table->string('reason', 255);
                $table->foreignId('reset_by')->constrained('users')->restrictOnDelete();
                $table->string('request_key', 64)->unique();
                $table->dateTime('reset_at')->index();
                $table->timestamps();

                $table->index(['service_id', 'token_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tq_service_token_resets');
    }
};
