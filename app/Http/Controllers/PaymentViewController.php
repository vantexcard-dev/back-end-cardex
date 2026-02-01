<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use Illuminate\Http\Request;

class PaymentViewController extends Controller
{
    /**
     * Afficher le formulaire de paiement personnalisé
     */
public function showPaymentForm($token)
{
    // Récupérer le lien de paiement
    $paymentLink = PaymentLink::where('token', $token)
        ->first();

    // Vérifier si le lien existe
    if (!$paymentLink) {
        return view('payments.not-found'); // Crée une vue pour lien non trouvé
    }

    // Vérifier si le lien est encore valide (24h)
    if ($paymentLink->status !== 'pending' || $paymentLink->created_at->addHours(24)->isPast()) {
        return view('payments.expired', [
            'paymentLink' => $paymentLink,
        ]);
    }

    // Calculer éventuellement le temps restant avant expiration
    $timeRemaining = max(0, $paymentLink->created_at->addHours(24)->diffInMinutes(now()));

    // Afficher le formulaire de paiement
    return view('payments.card-form', [
        'amount' => $paymentLink->amount,
        'currency' => $paymentLink->currency,
        'description' => $paymentLink->description,
        'paymentLinkId' => $paymentLink->id,
        'token' => $token,
        'stripeKey' => config('services.stripe.key'),
        'timeRemaining' => $timeRemaining,
    ]);
}

    
    /**
     * Page de succès
     */
    public function success($token)
    {
        $paymentLink = PaymentLink::where('token', $token)->firstOrFail();
        
        return view('payments.success', [
            'payment' => $paymentLink,
            'user' => $paymentLink->user
        ]);
    }
    
    /**
     * Page d'annulation
     */
    public function cancel($token)
    {
        return view('payments.cancel', [
            'token' => $token
        ]);
    }
}