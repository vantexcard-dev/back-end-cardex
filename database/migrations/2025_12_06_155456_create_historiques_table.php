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
        Schema::create('historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('transaction_id');
            $table->string('account_id');
            $table->string('card_id')->nullable();
            $table->string('type');
            $table->string('group');
            $table->timestamp('date');
            $table->timestamp('purchase_date')->nullable();
            $table->decimal('transaction_amount', 10, 2);
            $table->string('transaction_currency_code', 3);
            $table->decimal('account_amount', 10, 2);
            $table->string('account_currency_code', 3);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('exchange_rate', 8, 4)->nullable();
            $table->decimal('amount_xof', 12, 0)->nullable();
            $table->string('amount_formatted')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('payment_provider')->nullable();
            $table->string('payment_reference')->nullable();
            $table->boolean('wallet_transaction')->default(false);
            $table->decimal('balance_before', 12, 2)->default(0.00);
            $table->decimal('balance_after', 12, 2)->default(0.00);
            $table->enum('transaction_type', ['incoming','outgoing']);
            $table->string('merchant_name')->nullable();
            $table->string('merchant_category_code', 4)->nullable();
            $table->string('merchant_id')->nullable();
            $table->string('merchant_city')->nullable();
            $table->string('merchant_country_code', 3)->nullable();
            $table->string('terminal_id')->nullable();
            $table->string('status');
            $table->string('response')->nullable();
            $table->string('response_code')->nullable();
            $table->boolean('is_reversal')->default(false);
            $table->boolean('is_declined')->default(false);
            $table->boolean('is_cleared')->default(false);
            $table->text('description')->nullable();
            $table->string('sub_type')->nullable();
            $table->string('masked_card_number')->nullable();
            $table->string('original_authorization_id')->nullable();
            $table->json('enriched_merchant_data')->nullable();
            $table->string('sender_name')->nullable();
            $table->boolean('has_payment_document_files')->default(false);
            $table->boolean('has_payment_notes')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historiques');
    }
};
