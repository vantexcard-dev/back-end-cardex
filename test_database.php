<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\PaymentLink;

echo "=== TEST Base de données PaymentLinks ===\n\n";

// 1. Vérifier la table
echo "1. Vérification de la table...\n";
$columns = \DB::select("PRAGMA table_info(payment_links)");
echo "   Colonnes de la table:\n";
foreach ($columns as $col) {
    $notnull = $col->notnull ? 'NOT NULL' : 'NULL';
    $dflt_value = $col->dflt_value ? "DEFAULT: {$col->dflt_value}" : '';
    echo "   - {$col->name} ({$col->type}) {$notnull} {$dflt_value}\n";
}

// 2. Compter les enregistrements
echo "\n2. Nombre d'enregistrements: " . PaymentLink::count() . "\n";

// 3. Tester la création
echo "\n3. Test de création...\n";
try {
    // Nettoyer d'abord
    PaymentLink::truncate();
    
    $pl = PaymentLink::create([
        'user_id' => 1,
        'amount' => 100.50,
        'currency' => 'eur',
        'description' => 'Test',
    ]);
    
    echo "   ✓ SUCCÈS !\n";
    echo "   ID: {$pl->id}\n";
    echo "   Token: {$pl->token}\n";
    echo "   Amount: {$pl->amount}\n";
    echo "   Currency: {$pl->currency}\n";
    echo "   Status: {$pl->status}\n";
    echo "   Payout Status: {$pl->payout_status}\n";
    
} catch (Exception $e) {
    echo "   ✗ ÉCHEC !\n";
    echo "   Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
}

// 4. Vérifier l'enregistrement
echo "\n4. Vérification en base...\n";
$last = PaymentLink::latest()->first();
if ($last) {
    echo "   Dernier enregistrement:\n";
    echo "   - ID: {$last->id}\n";
    echo "   - Token: {$last->token}\n";
    echo "   - Amount: {$last->amount} {$last->currency}\n";
    echo "   - User ID: {$last->user_id}\n";
    echo "   - Created: {$last->created_at}\n";
} else {
    echo "   Aucun enregistrement trouvé.\n";
}

echo "\n=== TEST TERMINÉ ===\n";