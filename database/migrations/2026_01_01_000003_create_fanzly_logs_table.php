<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('fanzly_logs')) {
            Schema::create('fanzly_logs', function (Blueprint $table) {
                $table->id();
                $table->string('type', 40)->index();
                $table->string('phone', 40)->nullable()->index();
                $table->string('message_id', 100)->nullable()->index();
                $table->string('sender_type', 20)->nullable();
                $table->string('status', 40)->default('pending')->index();
                $table->unsignedInteger('latency_ms')->default(0);
                $table->longText('request_payload')->nullable();
                $table->longText('response_payload')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fanzly_logs');
    }
};

