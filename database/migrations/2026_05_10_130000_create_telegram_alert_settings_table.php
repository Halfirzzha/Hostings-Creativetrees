<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_alert_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Primary Telegram Alert');
            $table->boolean('is_active')->default(true)->index();
            $table->string('bot_token')->nullable();
            $table->string('chat_id')->nullable();
            $table->boolean('alert_on_webhook_failed')->default(true);
            $table->boolean('alert_on_provisioning_failed')->default(true);
            $table->boolean('alert_on_go_live_check_failed')->default(true);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_alert_settings');
    }
};
