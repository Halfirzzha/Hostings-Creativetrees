<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provisioning_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hosting_id')->constrained('hostings')->cascadeOnDelete();
            $table->foreignId('whm_server_id')->nullable()->constrained('whm_servers')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('action', [
                'create',
                'suspend',
                'unsuspend',
                'terminate',
                'change_package',
                'reset_password',
                'sync',
            ])->index();

            $table->enum('status', ['queued', 'running', 'success', 'failed', 'cancelled'])
                ->default('queued')
                ->index();

            $table->unsignedSmallInteger('attempt')->default(0);
            $table->string('idempotency_key')->unique();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provisioning_jobs');
    }
};

