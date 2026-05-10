<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whm_servers', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('name')->index();
            $table->string('server_location')->nullable()->comment('Datacenter / lokasi server, e.g. Jakarta ID');
            $table->boolean('is_primary')->default(false)->index()->comment('Server utama untuk provisioning otomatis');
            $table->unsignedInteger('max_accounts')->nullable()->comment('Batas maksimum akun hosting');

            // Connection
            $table->string('host')->index();
            $table->unsignedSmallInteger('port')->default(2087);
            $table->string('username')->index();
            $table->text('api_token')->comment('Encrypted WHM API token');
            $table->boolean('use_ssl')->default(true);
            $table->boolean('verify_tls')->default(true);

            // DNS Defaults
            $table->string('default_nameserver')->nullable()->comment('Nameserver 1 default untuk akun baru');
            $table->string('nameserver_2')->nullable()->comment('Nameserver 2 default untuk akun baru');
            $table->string('default_owner')->nullable()->comment('Default reseller owner di WHM');

            // Health
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active')->index();
            $table->timestamp('last_ping_at')->nullable();
            $table->enum('last_ping_status', ['unknown', 'ok', 'fail'])->default('unknown')->index();
            $table->string('last_ping_detail')->nullable()->comment('WHM version atau error message dari last ping');

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whm_servers');
    }
};
