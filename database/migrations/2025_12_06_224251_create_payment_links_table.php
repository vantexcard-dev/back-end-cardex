<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_links', function (Blueprint $table) {
            $table->id(); // ID auto-incrémenté
            
            // Clé étrangère vers users
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Champs Stripe
            $table->string('stripe_payment_intent_id')->nullable();
            $table->string('stripe_checkout_session_id')->nullable();
            $table->string('stripe_payment_link_id')->nullable();
            
            // Champs de base
            $table->string('token')->unique();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('eur');
            
            // Statuts (string au lieu de enum pour SQLite)
            $table->string('status')->default('pending'); // pending, processing, succeeded, canceled, failed
            $table->string('payout_status')->default('pending_72h'); // pending_72h, completed, failed
            
            // Dates
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('payout_scheduled_at')->nullable();
            $table->timestamp('payout_processed_at')->nullable();
            
            // Autres champs
            $table->json('metadata')->nullable();
            $table->text('description')->nullable();
            
            $table->timestamps();
            
            // Index
            $table->index('user_id');
            $table->index('token');
            $table->index('status');
            $table->index('payout_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_links');
    }
};