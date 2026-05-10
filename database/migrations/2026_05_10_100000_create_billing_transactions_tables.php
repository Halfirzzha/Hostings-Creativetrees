<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('billable');
            $table->string('item_name');
            $table->string('currency', 3)->default('IDR');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->enum('status', [
                'draft',
                'pending',
                'paid',
                'failed',
                'expired',
                'cancelled',
                'refunded',
                'partially_refunded',
            ])->default('draft')->index();
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('midtrans')->index();
            $table->string('provider_reference')->nullable()->index();
            $table->string('external_order_id')->nullable()->index();
            $table->string('transaction_id')->nullable()->index();
            $table->string('payment_type')->nullable()->index();
            $table->string('channel')->nullable()->index();
            $table->string('issuer')->nullable();
            $table->string('fraud_status')->nullable()->index();
            $table->string('transaction_status')->nullable()->index();
            $table->decimal('gross_amount', 18, 2)->default(0);
            $table->decimal('settlement_amount', 18, 2)->default(0);
            $table->timestamp('transaction_time')->nullable()->index();
            $table->timestamp('settlement_time')->nullable()->index();
            $table->timestamp('expiry_time')->nullable()->index();
            $table->json('va_numbers')->nullable();
            $table->json('payload')->nullable();
            $table->json('last_response')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('midtrans')->index();
            $table->string('event_type')->nullable()->index();
            $table->string('provider_reference')->nullable()->index();
            $table->string('signature_key')->nullable();
            $table->boolean('is_signature_valid')->default(false)->index();
            $table->enum('processing_status', ['pending', 'processed', 'failed'])->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->json('headers')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->constrained()->cascadeOnDelete();
            $table->string('refund_reference')->nullable()->index();
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('reason')->nullable();
            $table->enum('status', ['pending', 'processed', 'rejected', 'failed'])->default('pending')->index();
            $table->timestamp('processed_at')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refunds');
        Schema::dropIfExists('payment_webhook_logs');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('orders');
    }
};
