<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Vérifier si la table existe
        if (!Schema::hasTable('payment_links')) {
            Schema::create('payment_links', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->string('token')->unique();
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('currency', 3)->default('eur');
                $table->string('status')->default('pending');
                $table->string('payout_status')->default('pending_72h');
                $table->timestamps();
            });
            echo "Table payment_links créée.\n";
        } else {
            // 2. Ajouter les colonnes manquantes
            Schema::table('payment_links', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_links', 'amount')) {
                    $table->decimal('amount', 10, 2)->default(0)->after('token');
                    echo "Colonne 'amount' ajoutée.\n";
                }
                
                if (!Schema::hasColumn('payment_links', 'currency')) {
                    $table->string('currency', 3)->default('eur')->after('amount');
                    echo "Colonne 'currency' ajoutée.\n";
                }
                
                if (!Schema::hasColumn('payment_links', 'status')) {
                    $table->string('status')->default('pending')->after('currency');
                    echo "Colonne 'status' ajoutée.\n";
                }
                
                if (!Schema::hasColumn('payment_links', 'payout_status')) {
                    $table->string('payout_status')->default('pending_72h')->after('status');
                    echo "Colonne 'payout_status' ajoutée.\n";
                }
            });
        }
    }

    public function down(): void
    {
        // Pas de rollback nécessaire pour cette correction
    }
};