<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tq_issuers', function (Blueprint $table) {
            $table->string('slug', 64)->nullable()->after('name');
        });

        $usedSlugs = [];
        $issuers = DB::table('tq_issuers')->orderBy('id')->get(['id', 'name']);

        foreach ($issuers as $issuer) {
            $base = Str::slug((string) $issuer->name);
            if ($base === '') {
                $base = 'issuer-'.$issuer->id;
            }
            $base = substr($base, 0, 56);

            $candidate = $base;
            $suffix = 2;
            while (in_array($candidate, $usedSlugs, true)) {
                $candidate = $base.'-'.$suffix;
                $suffix++;
            }

            $usedSlugs[] = $candidate;

            DB::table('tq_issuers')
                ->where('id', $issuer->id)
                ->update(['slug' => $candidate]);
        }

        Schema::table('tq_issuers', function (Blueprint $table) {
            $table->string('slug', 64)->nullable(false)->unique('tq_issuers_slug_unique')->change();
        });

        Schema::table('tq_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('issued_by')->nullable()->change();
            $table->unsignedBigInteger('last_updated_by')->nullable()->change();
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS tq_tokens_one_called_per_counter');
            DB::statement("CREATE UNIQUE INDEX tq_tokens_one_called_per_counter ON tq_tokens (counter_id) WHERE status = 'CALLED' AND counter_id IS NOT NULL");
        }

        Schema::table('tq_token_events', function (Blueprint $table) {
            $table->unsignedBigInteger('action_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tq_token_events', function (Blueprint $table) {
            $table->unsignedBigInteger('action_by')->nullable(false)->change();
        });

        Schema::table('tq_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('issued_by')->nullable(false)->change();
            $table->unsignedBigInteger('last_updated_by')->nullable(false)->change();
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS tq_tokens_one_called_per_counter');
            DB::statement("CREATE UNIQUE INDEX tq_tokens_one_called_per_counter ON tq_tokens (counter_id) WHERE status = 'CALLED' AND counter_id IS NOT NULL");
        }

        Schema::table('tq_issuers', function (Blueprint $table) {
            $table->dropUnique('tq_issuers_slug_unique');
            $table->dropColumn('slug');
        });
    }
};
