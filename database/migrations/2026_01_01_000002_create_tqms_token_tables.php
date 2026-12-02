<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tq_token_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')
                ->constrained('tq_services')
                ->restrictOnDelete();
            $table->date('token_date');
            $table->unsignedInteger('last_serial')->default(0);
            $table->timestamps();

            $table->unique(['service_id', 'token_date'], 'tq_token_sequences_service_date_unique');
        });

        Schema::create('tq_tokens', function (Blueprint $table) {
            $table->id();
            $table->date('token_date');
            $table->string('token_no', 24);
            $table->unsignedInteger('serial_no');
            $table->foreignId('service_id')
                ->constrained('tq_services')
                ->restrictOnDelete();
            $table->foreignId('issuer_id')
                ->constrained('tq_issuers')
                ->restrictOnDelete();
            $table->foreignId('counter_id')
                ->nullable()
                ->constrained('tq_counters')
                ->restrictOnDelete();
            $table->string('status', 20);
            $table->foreignId('issued_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('queued_at');
            $table->dateTime('first_called_at')->nullable();
            $table->dateTime('called_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('last_updated_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('last_updated_at');
            $table->string('issue_request_key', 64)->unique('tq_tokens_issue_request_key_unique');
            $table->timestamps();

            $table->unique(['service_id', 'token_date', 'serial_no'], 'tq_tokens_service_date_serial_unique');
            $table->unique(['token_date', 'token_no'], 'tq_tokens_date_token_no_unique');

            $table->index(['token_date', 'status', 'service_id', 'queued_at', 'id'], 'tq_tokens_fifo_idx');
            $table->index(['counter_id', 'status'], 'tq_tokens_counter_status_idx');
            $table->index(['issuer_id', 'token_date'], 'tq_tokens_issuer_date_idx');
            $table->index(['completed_at', 'counter_id'], 'tq_tokens_completed_counter_idx');
        });

        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX tq_tokens_one_called_per_counter ON tq_tokens (counter_id) WHERE status = 'CALLED' AND counter_id IS NOT NULL");
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE tq_tokens ADD COLUMN active_called_counter_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'CALLED' THEN counter_id ELSE NULL END) STORED");
            DB::statement("CREATE UNIQUE INDEX tq_tokens_one_called_per_counter ON tq_tokens (active_called_counter_id)");
        }

        Schema::create('tq_token_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('token_id')
                ->constrained('tq_tokens')
                ->restrictOnDelete();
            $table->string('event_type', 20);
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->foreignId('counter_id')
                ->nullable()
                ->constrained('tq_counters')
                ->restrictOnDelete();
            $table->foreignId('action_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->dateTime('action_at');
            $table->string('reason', 255)->nullable();
            $table->string('request_key', 64)->nullable()->unique('tq_token_events_request_key_unique');

            $table->index(['token_id', 'id'], 'tq_token_events_token_id_idx');
            $table->index(['counter_id', 'event_type', 'id'], 'tq_token_events_counter_type_idx');
            $table->index(['action_at'], 'tq_token_events_action_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tq_token_events');
        Schema::dropIfExists('tq_tokens');
        Schema::dropIfExists('tq_token_sequences');
    }
};
