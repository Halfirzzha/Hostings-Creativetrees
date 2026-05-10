<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete()
                ->comment('Pemilik / pelanggan akun hosting ini');

            $table->foreignId('whm_server_id')
                ->nullable()
                ->constrained('whm_servers')
                ->nullOnDelete();

            $table->foreignId('hosting_plan_id')
                ->nullable()
                ->constrained('hosting_plans')
                ->nullOnDelete();

            // Core identifiers
            $table->string('name')->index();
            $table->string('domain')->index();
            $table->string('username')->index();

            // Provisioning data (nullable until provisioned)
            $table->string('ip_address')->nullable()->index();
            $table->string('access_cpanel')->nullable()->index();
            $table->text('password')->nullable()->comment('Encrypted cPanel password');
            $table->string('email')->nullable()->index();

            // Package & resource info (synced from WHM)
            $table->string('package')->nullable()->index();
            $table->unsignedBigInteger('quota')->nullable()->comment('MB');
            $table->unsignedBigInteger('disk_usage')->nullable()->comment('MB');
            $table->unsignedBigInteger('bandwidth_usage')->nullable()->comment('MB');
            $table->string('themes')->nullable();
            $table->string('hosting_provider')->nullable()->index();

            // Dates
            $table->timestamp('setup_date')->nullable()->index();
            $table->date('expiry_date')->nullable()->index();

            // Status & sync
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->index();
            $table->string('external_service_id')->nullable()->index();
            $table->timestamp('last_synced_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hostings');
    }
};
