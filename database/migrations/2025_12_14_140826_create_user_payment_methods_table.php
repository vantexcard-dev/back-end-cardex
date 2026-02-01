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
    Schema::create('user_payment_methods', function (Blueprint $table) {
    $table->id();

    // Pays (Benin, Togo, Ivory Coast)
    $table->string('country');

    // Méthode de paiement
    $table->string('payment_method_id'); // flooz, momo, wave
    $table->string('payment_method_name');
    $table->string('payment_method_logo')->nullable();
    $table->string('payment_method_color')->nullable();

    // Conditions
    $table->decimal('fees', 5, 2)->default(0);
    $table->unsignedInteger('min_amount')->default(0);
    $table->unsignedInteger('max_amount')->default(0);

    // URLs
    $table->string('url_checkout')->nullable();
    $table->string('url_payout')->nullable();

    $table->boolean('is_active')->default(true);

    $table->timestamps();

    $table->unique(['country', 'payment_method_id']);
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_payment_methods');
    }
};
