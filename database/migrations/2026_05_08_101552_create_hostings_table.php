<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hostings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->index();
            $table->string('domain')->index();
            $table->string('ip_address')->index();
            $table->string('access_cpanel')->index();
            $table->string('username')->index();
            $table->string('password')->index();
            $table->string('email')->index();
            $table->time('setup_date')->index();
            $table->string('quota')->index();
            $table->string('disk_usage')->index();
            $table->string('package')->index();
            $table->string('bandwidth_usage')->index();
            $table->string('themes')->index();
            $table->date('expiry_date')->index();
            $table->string('hosting_provider')->index();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hostings');
    }
};
