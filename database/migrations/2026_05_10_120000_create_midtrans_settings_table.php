<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('midtrans_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Primary Midtrans Configuration');
            $table->enum('environment', ['sandbox', 'production'])->default('sandbox')->index();
            $table->boolean('is_active')->default(true)->index();

            // Sandbox credentials — disimpan terenkripsi (application-level encryption)
            $table->text('sandbox_server_key')->nullable()->comment('Encrypted');
            $table->text('sandbox_client_key')->nullable()->comment('Encrypted');
            $table->string('sandbox_merchant_id')->nullable();

            // Production credentials — disimpan terenkripsi
            $table->text('production_server_key')->nullable()->comment('Encrypted');
            $table->text('production_client_key')->nullable()->comment('Encrypted');
            $table->string('production_merchant_id')->nullable();

            // Payment options
            $table->boolean('is_3ds')->default(true)->comment('Wajibkan 3D Secure untuk kartu kredit');
            $table->boolean('is_sanitized')->default(true)->comment('Sanitize input sebelum dikirim ke Midtrans');
            $table->unsignedSmallInteger('payment_expiry_minutes')->default(1440)->comment('Durasi window pembayaran (default 24 jam)');
            $table->json('enabled_payments')->nullable()->comment('Metode pembayaran yang diaktifkan, null = semua');

            // Webhook & redirect
            $table->boolean('append_notif_url')->default(false);
            $table->string('notification_url', 512)->nullable()->comment('URL webhook Midtrans mengirim notifikasi');
            $table->string('finish_url', 512)->nullable();
            $table->string('unfinish_url', 512)->nullable();
            $table->string('error_url', 512)->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_settings');
    }
};
