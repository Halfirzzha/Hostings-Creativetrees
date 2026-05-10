<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosting_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('code')->unique();
            $table->string('provider_package')->index();
            $table->unsignedSmallInteger('cpu_cores')->nullable();
            $table->unsignedInteger('ram_mb')->nullable();
            $table->unsignedBigInteger('storage_mb')->nullable();
            $table->unsignedBigInteger('bandwidth_mb')->nullable();
            $table->decimal('monthly_price', 14, 2)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('description')->nullable();

            // Batas fitur cPanel / WHM (null = unlimited)
            $table->unsignedSmallInteger('max_addon_domains')->nullable()->comment('null = unlimited');
            $table->unsignedSmallInteger('max_subdomains')->nullable()->comment('null = unlimited');
            $table->unsignedSmallInteger('max_email_accounts')->nullable()->comment('null = unlimited');
            $table->unsignedSmallInteger('max_databases')->nullable()->comment('null = unlimited');
            $table->unsignedSmallInteger('max_ftp_accounts')->nullable()->comment('null = unlimited');
            $table->unsignedInteger('max_inodes')->nullable()->comment('null = unlimited');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_plans');
    }
};

