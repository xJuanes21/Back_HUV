<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dynamic_forms', function (Blueprint $table) {
            $table->boolean('reminder_enabled')->default(false);
            $table->string('reminder_frequency')->default('daily');
            $table->time('reminder_time')->nullable();
            $table->timestamp('reminder_last_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('dynamic_forms', function (Blueprint $table) {
            $table->dropColumn([
                'reminder_enabled',
                'reminder_frequency',
                'reminder_time',
                'reminder_last_sent_at',
            ]);
        });
    }
};