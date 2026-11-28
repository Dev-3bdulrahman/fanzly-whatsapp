<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('fanzly_campaigns')) {
            Schema::create('fanzly_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('sender_type', 20)->default('custom');
                $table->text('message_template');
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->string('status', 30)->default('pending');
                $table->unsignedInteger('delay_ms')->default(350);
                $table->longText('recipients_payload')->nullable();
                $table->longText('results_payload')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fanzly_campaigns');
    }
};

