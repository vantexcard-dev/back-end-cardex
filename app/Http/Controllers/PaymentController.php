<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Models\Wallet;
use App\Models\Historique;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Stripe\StripeClient;

class PaymentController extends Controller
{
    private $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Créer un lien de paiement Stripe
     */
/**
 * Créer un lien de paiement (l'utilisateur choisit le montant)
 */
public function createPaymentLink(Request $request)
{
    $request->validate([
        'amount' => 'required|numeric|min:10',
        'currency' => 'sometimes|string|size:3',
        'description' => 'nullable|string',
    ]);

    $user = $request->user();
    
    // Créer le lien de paiement
    $paymentLink = PaymentLink::create([
        'user_id' => $user->id,
        'amount' => $request->amount,
        'currency' => $request->currency ?? 'eur',
        'description' => $request->description ?? 'Dépôt',
        'status' => 'pending',
        'payout_status' => 'pending_72h',
        'metadata' => [
            'is_first_deposit' => !$user->wallet()->exists(),
            'user_email' => $user->email,
            'user_name' => $user->name,
        ],
    ]);

    return response()->json([
        'payment_url' => url("/pay/{$paymentLink->token}"),
        'payment_id' => $paymentLink->id,
        'token' => $paymentLink->token,
        'amount' => $paymentLink->amount,
        'currency' => $paymentLink->currency,
        'description' => $paymentLink->description,
        'expires_in' => 24,
        'expires_at' => $paymentLink->created_at->addHours(24)->format('Y-m-d H:i:s'),
    ]);
}

    /**
     * Traiter un paiement par carte direct (pour votre vue personnalisée)
     */
    public function processCardPayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|integer',
            'currency' => 'required|string|size:3',
            'payment_method_id' => 'required|string',
            'payment_link_id' => 'required|uuid',
            'token' => 'required|string',
        ]);

        try {
            // Vérifier le lien de paiement
            $paymentLink = PaymentLink::where('id', $request->payment_link_id)
                ->where('token', $request->token)
                ->where('status', 'pending')
                ->firstOrFail();

            // Vérifier si le lien est encore valide
            if ($paymentLink->created_at->addHours(24)->isPast()) {
                return response()->json([
                    'error' => 'Ce lien de paiement a expiré'
                ], 410);
            }

            // Récupérer ou créer le client Stripe
            $customerId = $this->getOrCreateCustomer($paymentLink->user);

            // Créer un Payment Intent
            $paymentIntent = $this->stripe->paymentIntents->create([
                'amount' => $request->amount,
                'currency' => strtolower($request->currency),
                'payment_method' => $request->payment_method_id,
                'customer' => $customerId,
                'confirmation_method' => 'manual',
                'confirm' => true,
                'metadata' => [
                    'user_id' => $paymentLink->user_id,
                    'payment_link_id' => $paymentLink->id,
                    'description' => $paymentLink->description,
                ],
                'description' => $paymentLink->description ?? 'Recharge de portefeuille',
            ]);

            // Vérifier si une action supplémentaire est nécessaire (3D Secure)
            if ($paymentIntent->status === 'requires_action' || 
                $paymentIntent->status === 'requires_confirmation') {
                
                return response()->json([
                    'requires_action' => true,
                    'client_secret' => $paymentIntent->client_secret,
                    'payment_intent_id' => $paymentIntent->id,
                ]);
            }

            // Paiement réussi immédiatement
            if ($paymentIntent->status === 'succeeded') {
                $this->handleSuccessfulPayment($paymentIntent, $paymentLink);
                
                return response()->json([
                    'success' => true,
                    'transaction_id' => $paymentIntent->id,
                    'message' => 'Paiement traité avec succès',
                ]);
            }

            // Autres statuts
            return response()->json([
                'error' => 'Le paiement nécessite une action supplémentaire',
                'status' => $paymentIntent->status,
            ], 400);

        } catch (\Stripe\Exception\CardException $e) {
            // Erreur de carte
            $error = $e->getError();
            return response()->json([
                'error' => $error->message,
                'code' => $error->code,
                'decline_code' => $error->decline_code ?? null,
            ], 400);
        } catch (\Exception $e) {
            \Log::error('Payment processing error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'error' => 'Une erreur est survenue lors du traitement du paiement',
                'details' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Confirmer un paiement avec 3D Secure
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
            'payment_link_id' => 'required|uuid',
        ]);

        try {
            // Confirmer le Payment Intent
            $paymentIntent = $this->stripe->paymentIntents->confirm(
                $request->payment_intent_id
            );

            // Vérifier le statut
            if ($paymentIntent->status === 'succeeded') {
                $paymentLink = PaymentLink::findOrFail($request->payment_link_id);
                $this->handleSuccessfulPayment($paymentIntent, $paymentLink);
                
                return response()->json([
                    'success' => true,
                    'transaction_id' => $paymentIntent->id,
                ]);
            }

            return response()->json([
                'error' => 'Échec de la confirmation du paiement',
                'status' => $paymentIntent->status,
            ], 400);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Traiter un paiement réussi (pour paiement direct par carte)
     */
    private function handleSuccessfulPayment($paymentIntent, $paymentLink)
    {
        DB::transaction(function () use ($paymentIntent, $paymentLink) {
            // Mettre à jour le lien de paiement
            $paymentLink->update([
                'status' => 'succeeded',
                'payout_status' => 'pending_72h',
                'paid_at' => now(),
                'payout_scheduled_at' => now()->addHours(72),
                'stripe_payment_intent_id' => $paymentIntent->id,
            ]);

            // Créer l'historique
            Historique::create([
                'user_id' => $paymentLink->user_id,
                'transaction_id' => $paymentIntent->id,
                'account_id' => 'stripe_' . $paymentLink->user_id,
                'type' => 'card_payment',
                'group' => 'stripe_payment',
                'date' => now(),
                'purchase_date' => now(),
                'transaction_amount' => $paymentLink->amount,
                'transaction_currency_code' => strtoupper($paymentLink->currency),
                'account_amount' => $paymentLink->amount,
                'account_currency_code' => strtoupper($paymentLink->currency),
                'total_amount' => $paymentLink->amount,
                'payment_method' => 'card',
                'payment_provider' => 'stripe',
                'payment_reference' => $paymentIntent->id,
                'wallet_transaction' => false,
                'transaction_type' => 'incoming',
                'merchant_name' => 'Paiement par carte',
                'status' => 'completed',
                'description' => $paymentLink->description ?? 'Paiement par carte',
            ]);

            // Envoyer une notification à l'utilisateur
            $this->sendPaymentNotification($paymentLink);
        });
    }

    /**
     * Webhook Stripe pour traiter les paiements
     */
    public function stripeWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        \Log::info('Stripe webhook received', [
            'signature' => $sigHeader ? 'present' : 'missing',
            'payload_size' => strlen($payload),
        ]);

        try {
            $event = \Stripe\Webhook::constructEvent(
                $payload, $sigHeader, $endpointSecret
            );
        } catch (\Exception $e) {
            \Log::error('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        \Log::info('Stripe webhook event', [
            'type' => $event->type,
            'id' => $event->id,
        ]);

        switch ($event->type) {
            case 'checkout.session.completed':
                $session = $event->data->object;
                $this->handlePaymentSuccess($session);
                break;

            case 'payment_intent.succeeded':
                $paymentIntent = $event->data->object;
                $this->handlePaymentIntentSuccess($paymentIntent);
                break;

            case 'payment_intent.payment_failed':
                $paymentIntent = $event->data->object;
                $this->handlePaymentFailure($paymentIntent);
                break;
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Traiter un paiement réussi (pour webhook)
     */
    private function handlePaymentSuccess($session)
    {
        DB::transaction(function () use ($session) {
            // Trouver le payment link correspondant
            $paymentLink = PaymentLink::where('stripe_checkout_session_id', $session->id)
                ->orWhere('stripe_payment_link_id', $session->payment_link)
                ->first();

            if (!$paymentLink) {
                \Log::warning('Payment link not found for session', [
                    'session_id' => $session->id,
                    'payment_link' => $session->payment_link,
                ]);
                return;
            }

            // Mettre à jour le statut
            $paymentLink->update([
                'status' => 'succeeded',
                'payout_status' => 'pending_72h',
                'paid_at' => now(),
                'payout_scheduled_at' => now()->addHours(72),
                'stripe_payment_intent_id' => $session->payment_intent,
            ]);

            // Créer une entrée dans l'historique
            Historique::create([
                'user_id' => $paymentLink->user_id,
                'transaction_id' => $session->payment_intent,
                'account_id' => 'stripe_' . $paymentLink->user_id,
                'type' => 'payment',
                'group' => 'stripe_payment',
                'date' => now(),
                'purchase_date' => now(),
                'transaction_amount' => $paymentLink->amount,
                'transaction_currency_code' => strtoupper($paymentLink->currency),
                'account_amount' => $paymentLink->amount,
                'account_currency_code' => strtoupper($paymentLink->currency),
                'total_amount' => $paymentLink->amount,
                'amount_xof' => $this->convertToXOF($paymentLink->amount, $paymentLink->currency),
                'payment_method' => 'stripe',
                'payment_provider' => 'stripe',
                'payment_reference' => $session->id,
                'wallet_transaction' => false,
                'transaction_type' => 'incoming',
                'merchant_name' => 'Stripe Payment',
                'status' => 'completed',
                'description' => 'Paiement via Stripe - En attente de transfert dans 72h',
            ]);

            // Envoyer une notification
            $this->sendPaymentNotification($paymentLink);
        });
    }

    /**
     * Traiter un Payment Intent réussi (webhook)
     */
    private function handlePaymentIntentSuccess($paymentIntent)
    {
        DB::transaction(function () use ($paymentIntent) {
            // Chercher par payment_intent_id
            $paymentLink = PaymentLink::where('stripe_payment_intent_id', $paymentIntent->id)->first();
            
            if (!$paymentLink) {
                // Essayer de trouver par metadata
                $metadata = $paymentIntent->metadata;
                $paymentLinkId = $metadata->payment_link_id ?? null;
                
                if ($paymentLinkId) {
                    $paymentLink = PaymentLink::find($paymentLinkId);
                }
            }

            if ($paymentLink && $paymentLink->status !== 'succeeded') {
                $paymentLink->update([
                    'status' => 'succeeded',
                    'payout_status' => 'pending_72h',
                    'paid_at' => now(),
                    'payout_scheduled_at' => now()->addHours(72),
                ]);

                // Envoyer une notification
                $this->sendPaymentNotification($paymentLink);
            }
        });
    }

    /**
     * Traiter un paiement échoué
     */
    private function handlePaymentFailure($paymentIntent)
    {
        $paymentLink = PaymentLink::where('stripe_payment_intent_id', $paymentIntent->id)->first();
        
        if ($paymentLink) {
            $paymentLink->update([
                'status' => 'failed',
                'payout_status' => 'failed',
            ]);

            // Log de l'erreur
            \Log::warning('Payment failed', [
                'payment_link_id' => $paymentLink->id,
                'payment_intent_id' => $paymentIntent->id,
                'user_id' => $paymentLink->user_id,
            ]);
        }
    }

    /**
     * Vérifier et traiter les transferts en attente
     */
    public function processScheduledPayouts()
    {
        $pendingPayouts = PaymentLink::where('status', 'succeeded')
            ->where('payout_status', 'pending_72h')
            ->where('payout_scheduled_at', '<=', now())
            ->with('user')
            ->get();

        foreach ($pendingPayouts as $payment) {
            DB::transaction(function () use ($payment) {
                // Trouver ou créer le wallet de l'utilisateur
                $wallet = Wallet::firstOrCreate(
                    ['user_id' => $payment->user_id],
                    [
                        'wallet_id' => 'wallet_' . Str::random(16),
                        'balance' => 0,
                    ]
                );

                // Sauvegarder l'ancien solde
                $oldBalance = $wallet->balance;

                // Créditer le wallet
                $wallet->increment('balance', $payment->amount);

                // Mettre à jour le statut du paiement
                $payment->update([
                    'payout_status' => 'completed',
                    'payout_processed_at' => now(),
                ]);

                // Créer l'entrée d'historique pour le transfert vers le wallet
                Historique::create([
                    'user_id' => $payment->user_id,
                    'transaction_id' => 'transfer_' . $payment->id,
                    'account_id' => $wallet->wallet_id,
                    'type' => 'wallet_credit',
                    'group' => 'wallet_transfer',
                    'date' => now(),
                    'transaction_amount' => $payment->amount,
                    'transaction_currency_code' => strtoupper($payment->currency),
                    'account_amount' => $payment->amount,
                    'account_currency_code' => strtoupper($payment->currency),
                    'total_amount' => $payment->amount,
                    'payment_method' => 'wallet_transfer',
                    'wallet_transaction' => true,
                    'balance_before' => $oldBalance,
                    'balance_after' => $oldBalance + $payment->amount,
                    'transaction_type' => 'incoming',
                    'status' => 'completed',
                    'description' => 'Transfert depuis paiement Stripe après 72h',
                ]);

                // Envoyer une notification
                $this->sendPayoutNotification($payment, $wallet);
            });
        }

        return response()->json([
            'processed' => $pendingPayouts->count(),
            'message' => 'Payouts processed successfully',
        ]);
    }

    /**
     * Récupérer l'état d'un paiement
     */
    public function getPaymentStatus($token)
    {
        $payment = PaymentLink::where('token', $token)
            ->with('user')
            ->firstOrFail();

        return response()->json([
            'status' => $payment->status,
            'payout_status' => $payment->payout_status,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'paid_at' => $payment->paid_at,
            'payout_scheduled_at' => $payment->payout_scheduled_at,
            'payout_processed_at' => $payment->payout_processed_at,
            'time_remaining' => $payment->paid_at 
                ? max(0, $payment->paid_at->addHours(72)->diffInSeconds(now()))
                : null,
        ]);
    }

    /**
     * Récupérer ou créer un client Stripe
     */
    private function getOrCreateCustomer(User $user)
    {
        // Vérifier si l'utilisateur a déjà un customer_id
        if ($user->stripe_customer_id) {
            return $user->stripe_customer_id;
        }

        // Créer un nouveau customer Stripe
        $customer = $this->stripe->customers->create([
            'email' => $user->email,
            'name' => $user->name,
            'metadata' => [
                'user_id' => $user->id,
                'app' => config('app.name'),
            ],
        ]);

        // Sauvegarder le customer_id
        $user->update(['stripe_customer_id' => $customer->id]);

        return $customer->id;
    }

    /**
     * Envoyer une notification de paiement réussi
     */
    private function sendPaymentNotification(PaymentLink $paymentLink)
    {
        try {
            // Vous pouvez utiliser Laravel Notifications, emails, ou un service tiers
            $user = $paymentLink->user;
            
            // Exemple avec mail
            /*
            \Mail::to($user->email)->send(new \App\Mail\PaymentReceived(
                $paymentLink->amount,
                $paymentLink->currency,
                $paymentLink->payout_scheduled_at
            ));
            */
            
            // Log pour le moment
            \Log::info('Payment notification sent', [
                'user_id' => $user->id,
                'email' => $user->email,
                'amount' => $paymentLink->amount,
                'currency' => $paymentLink->currency,
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to send payment notification', [
                'error' => $e->getMessage(),
                'payment_link_id' => $paymentLink->id,
            ]);
        }
    }

    /**
     * Envoyer une notification de transfert vers le wallet
     */
    private function sendPayoutNotification(PaymentLink $paymentLink, Wallet $wallet)
    {
        try {
            $user = $paymentLink->user;
            
            // Log pour le moment
            \Log::info('Payout notification sent', [
                'user_id' => $user->id,
                'email' => $user->email,
                'amount' => $paymentLink->amount,
                'currency' => $paymentLink->currency,
                'new_balance' => $wallet->balance,
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to send payout notification', [
                'error' => $e->getMessage(),
                'payment_link_id' => $paymentLink->id,
            ]);
        }
    }

    /**
     * Convertir un montant en XOF (exemple)
     */
    private function convertToXOF($amount, $currency)
    {
        $rates = [
            'eur' => 655.957,
            'usd' => 600.0,
            'xof' => 1,
        ];

        return $amount * ($rates[strtolower($currency)] ?? 1);
    }

    /**
     * Récupérer les détails d'un lien de paiement (pour afficher dans la vue)
     */
    public function getPaymentDetails($token)
    {
        $paymentLink = PaymentLink::where('token', $token)
            ->where('status', 'pending')
            ->firstOrFail();

        // Vérifier si le lien est encore valide
        if ($paymentLink->created_at->addHours(24)->isPast()) {
            abort(410, 'Ce lien de paiement a expiré');
        }

        return response()->json([
            'id' => $paymentLink->id,
            'amount' => $paymentLink->amount,
            'currency' => $paymentLink->currency,
            'description' => $paymentLink->description,
            'token' => $paymentLink->token,
            'created_at' => $paymentLink->created_at,
            'expires_at' => $paymentLink->created_at->addHours(24),
        ]);
    }
}