<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_print_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('show_org_logo')->default(true);
            $table->boolean('show_org_name')->default(true);
            $table->boolean('show_org_subtitle')->default(true);
            $table->boolean('show_org_address')->default(true);
            $table->boolean('show_org_phone')->default(true);
            $table->boolean('show_org_website')->default(true);

            $table->boolean('show_service_name')->default(true);
            $table->boolean('show_token_number_label')->default(true);
            $table->boolean('show_service_date')->default(true);
            $table->boolean('show_issued_date')->default(true);
            $table->boolean('show_issued_time')->default(true);
            $table->boolean('show_issuer_name')->default(true);

            $table->boolean('show_english_instruction')->default(true);
            $table->boolean('show_bangla_instruction')->default(true);
            $table->boolean('show_separator_lines')->default(true);

            $table->string('english_instruction', 300)->nullable();
            $table->string('bangla_instruction', 300)->nullable();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });

        $now = now('UTC');
        DB::table('token_print_settings')->insert([
            'show_org_logo' => true,
            'show_org_name' => true,
            'show_org_subtitle' => true,
            'show_org_address' => true,
            'show_org_phone' => true,
            'show_org_website' => true,
            'show_service_name' => true,
            'show_token_number_label' => true,
            'show_service_date' => true,
            'show_issued_date' => true,
            'show_issued_time' => true,
            'show_issuer_name' => true,
            'show_english_instruction' => true,
            'show_bangla_instruction' => true,
            'show_separator_lines' => true,
            'english_instruction' => 'Please wait for your token number to be announced on the display.',
            'bangla_instruction' => 'অনুগ্রহ করে ডিসপ্লেতে আপনার টোকেন নম্বর দেখার জন্য অপেক্ষা করুন।',
            'updated_by' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('token_print_settings');
    }
};
