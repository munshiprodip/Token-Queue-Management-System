<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tq_service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('tq_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('tq_service_categories')
                ->restrictOnDelete();
            $table->string('name', 120);
            $table->string('token_prefix', 8)->unique();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['category_id', 'name'], 'tq_services_category_name_unique');
        });

        Schema::create('tq_issuers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('location', 150)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('tq_issuer_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issuer_id')
                ->constrained('tq_issuers')
                ->restrictOnDelete();
            $table->foreignId('service_id')
                ->constrained('tq_services')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['issuer_id', 'service_id'], 'tq_issuer_services_unique');
        });

        Schema::create('tq_counters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 120);
            $table->string('location', 150)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_open')->default(false)->index();
            $table->foreignId('operator_user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('opened_at')->nullable();
            $table->foreignId('last_action_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('last_action_at')->nullable();
            $table->string('last_action_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('tq_counter_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('counter_id')
                ->constrained('tq_counters')
                ->restrictOnDelete();
            $table->foreignId('service_id')
                ->constrained('tq_services')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['counter_id', 'service_id'], 'tq_counter_services_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('issuer_id')
                ->references('id')
                ->on('tq_issuers')
                ->restrictOnDelete();
            $table->foreign('counter_id')
                ->references('id')
                ->on('tq_counters')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['issuer_id']);
            $table->dropForeign(['counter_id']);
        });

        Schema::dropIfExists('tq_counter_services');
        Schema::dropIfExists('tq_counters');
        Schema::dropIfExists('tq_issuer_services');
        Schema::dropIfExists('tq_issuers');
        Schema::dropIfExists('tq_services');
        Schema::dropIfExists('tq_service_categories');
    }
};
