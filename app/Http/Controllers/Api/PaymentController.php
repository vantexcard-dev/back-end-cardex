<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Models\Wallet;
use App\Models\Historique;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;
use Illuminate\Support\Facades\Http; // ✅ IMPORT OBLIGATOIRE

class PaymentController extends Controller
{
    private StripeClient $stripe;
    // délai par défaut en minutes (72h = 4320 minutes)
    private int $defaultPayoutDelayMinutes = 4320;

    public function __construct()
    {
        $secret = config('services.stripe.secret') ?: env('STRIPE_SECRET');
        if (empty($secret)) {
            Log::critical('Stripe secret key missing.');
        }
        $this->stripe = new StripeClient($secret);
    }
/**
     * Envoyer le paiement (checkout ou payout)
     */
public function requestPayment(Request $request)
{
    $request->validate([
        'country' => 'required|string|in:Benin,Togo,Ivory Coast',
        'payment_method_id' => 'required|string',
        'amount' => 'required|integer|min:100',
        'phoneNumber' => 'required|string',
        'type' => 'required|string|in:checkout,payout',
    ]);

    $method = \App\Models\UserPaymentMethod::where('country', $request->country)
        ->where('payment_method_id', $request->payment_method_id)
        ->where('is_active', true)
        ->first();

    if (!$method) {
        return response()->json([
            'success' => false,
            'message' => 'Payment method not available for this country',
        ], 422);
    }

    $url = $request->type === 'checkout'
        ? $method->url_checkout
        : $method->url_payout;

    if (!$url) {
        return response()->json([
            'success' => false,
            'message' => 'No URL configured for this payment type',
        ], 422);
    }

    $amount = (int) abs($request->amount);
    $phoneNumber = preg_replace('/\D/', '', $request->phoneNumber);

    try {
        $response = Http::timeout(30)
            ->withToken(env('FEEXPAY_API_TOKEN'))
            ->post($url, [
                'shop' => env('FEEXPAY_SHOP_ID'),
                'amount' => $amount,
                'phoneNumber' => $phoneNumber,
            ]);

        $json = $response->json();

        if ($response->failed() || isset($json['error'])) {
            return response()->json([
                'success' => false,
                'message' => 'Payment request rejected by provider',
                'provider_response' => $json,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $json,
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'Internal server error',
            'error' => $e->getMessage(),
        ], 500);
    }
}

    /**
     * Récupérer le statut d’une transaction par référence
     */
    public function getPaymentStatu(Request $request)
    {
        $request->validate([
            'reference' => 'required|string',
        ]);

        $url = 'https://api.feexpay.me/api/transactions/public/single/status/' . $request->reference;

        try {
            $response = Http::withToken(env('FEEXPAY_API_TOKEN'))
                ->get($url);

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to fetch payment status',
                    'error' => $response->body(),
                ], $response->status());
            }

            return response()->json([
                'success' => true,
                'data' => $response->json(),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    /**
 * Récupérer les méthodes de payout disponibles pour un pays
 */
public function payoutRequest(Request $request)
{
    $request->validate([
        'country' => 'required|string|in:Benin,Togo,Ivory Coast',
    ]);

    $country = $request->country;

    // Récupérer les méthodes actives pour ce pays depuis la table UserPaymentMethod
    $methods = \App\Models\UserPaymentMethod::where('country', $country)
        ->where('is_active', true)
        ->get(['payment_method_id', 'payment_method_name', 'payment_method_logo', 'payment_method_color', 'fees', 'min_amount', 'max_amount', 'url_checkout', 'url_payout']);

    return response()->json([
        'success' => true,
        'country' => $country,
        'methods' => $methods,
    ]);
}

/**
 * Effectuer un payout vers FeexPay
 */
public function payoutExecute(Request $request)
{
    $request->validate([
        'country' => 'required|string|in:Benin,Togo,Ivory Coast',
        'payment_method_id' => 'required|string',
        'amount' => 'required|integer|min:50',
        'phoneNumber' => 'required|string',
        'motif' => 'required|string|max:255',
        'network' => 'required|string|in:MTN,MOOV',
    ]);

    $method = \App\Models\UserPaymentMethod::where('country', $request->country)
        ->where('payment_method_id', $request->payment_method_id)
        ->where('is_active', true)
        ->first();

    if (!$method) {
        return response()->json(['success' => false, 'message' => 'Méthode de paiement non disponible'], 422);
    }

    $response = Http::timeout(30)
        ->withToken(env('FEEXPAY_API_TOKEN'))
        ->post($method->url_payout, [
            'shop' => env('FEEXPAY_SHOP_ID'),
            'amount' => $request->amount,
            'phoneNumber' => preg_replace('/\D/', '', $request->phoneNumber),
            'network' => strtoupper($request->network),
            'motif' => $request->motif,
        ]);

    $json = $response->json();

    if ($response->failed() || isset($json['error'])) {
        return response()->json([
            'success' => false,
            'message' => 'Payment request rejected by provider',
            'provider_response' => $json,
        ], 422);
    }

    return response()->json([
        'success' => true,
        'data' => $json,
    ]);
}

    /**
     * Créer un lien de paiement
     */
    public function createPaymentLink(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'currency' => 'sometimes|string|max:3',
            'description' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Non authentifié'], 401);
        }

        $currency = strtolower($request->currency ?? 'eur');

        $paymentLink = PaymentLink::create([
            'user_id' => $user->id,
            'amount' => $request->amount,
            'currency' => $currency,
            'description' => $request->description ?? 'Dépôt',
            'status' => 'pending',
            'payout_status' => 'pending',
            'token' => Str::uuid()->toString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lien de paiement créé',
            'data' => [
                'payment_url' => url("/pay/{$paymentLink->token}"),
                'payment_id' => $paymentLink->id,
                'token' => $paymentLink->token,
                'amount' => $paymentLink->amount,
                'currency' => $paymentLink->currency,
                'description' => $paymentLink->description,
            ]
        ], 201);
    }

    /**
     * Créer un Payment Intent pour le paiement par carte
     */
    public function createPaymentIntent(Request $request)
    {
        $request->validate([
            'payment_link_id' => 'required',
            'token' => 'required|string',
            'amount' => 'required|integer|min:100',
            'currency' => 'required|string|in:eur,usd',
        ]);

        $paymentLink = PaymentLink::where('id', $request->payment_link_id)
            ->where('token', $request->token)
            ->first();

        if (!$paymentLink) {
            return response()->json(['success' => false, 'error' => 'Lien de paiement invalide'], 404);
        }

        $user = $request->user() ?? $paymentLink->user;

        if ($paymentLink->status !== 'pending') {
            return response()->json(['success' => false, 'error' => 'Lien déjà utilisé'], 410);
        }

        $amountInCents = intval($paymentLink->amount * 100);

        $customerId = $this->getOrCreateCustomer($user);

        $paymentIntent = $this->stripe->paymentIntents->create([
            'amount' => $amountInCents,
            'currency' => strtolower($request->currency),
            'customer' => $customerId,
            'metadata' => [
                'user_id' => $user->id,
                'payment_link_id' => $paymentLink->id,
            ],
            'automatic_payment_methods' => ['enabled' => true],
        ]);

        $paymentLink->update(['stripe_payment_intent_id' => $paymentIntent->id]);

        return response()->json([
            'success' => true,
            'client_secret' => $paymentIntent->client_secret,
            'payment_intent_id' => $paymentIntent->id,
        ]);
    }

    /**
     * Traiter un paiement par carte (status checking / confirm)
     */
    public function processCardPayment(Request $request)
    {
        Log::info('=== DEBUT processCardPayment ===');

        try {
            $validated = $request->validate([
                'payment_intent_id' => 'required|string',
                'payment_link_id' => 'required',
                'token' => 'required|string',
            ]);

            $paymentLink = PaymentLink::where('id', $validated['payment_link_id'])
                ->where('token', $validated['token'])
                ->first();

            if (!$paymentLink) {
                Log::error('processCardPayment: payment link not found', ['payload' => $validated]);
                return response()->json(['success' => false, 'error' => 'Lien de paiement non valide'], 404);
            }

            $user = $request->user() ?? $paymentLink->user;
            if (!$user) {
                Log::error('processCardPayment: no user associated and not auth');
                return response()->json(['success' => false, 'error' => 'Non authentifié'], 401);
            }

            // Retrieve PaymentIntent from Stripe
            try {
                $paymentIntent = $this->stripe->paymentIntents->retrieve($validated['payment_intent_id']);
            } catch (ApiErrorException $e) {
                Log::error('Stripe API Error retrieve PaymentIntent:', ['message' => $e->getMessage()]);
                return response()->json(['success' => false, 'error' => 'Erreur Stripe: ' . $e->getMessage()], 400);
            }

            Log::info('Payment Intent récupéré:', ['id' => $paymentIntent->id, 'status' => $paymentIntent->status]);

            switch ($paymentIntent->status) {
                case 'succeeded':
                    if ($paymentLink->status !== 'succeeded') {
                        $this->handleSuccessfulPayment($paymentIntent, $paymentLink);
                    }
                    return response()->json(['success' => true, 'transaction_id' => $paymentIntent->id, 'message' => 'Paiement traité avec succès']);
                case 'requires_confirmation':
                    try {
                        $confirmedIntent = $this->stripe->paymentIntents->confirm($paymentIntent->id);
                    } catch (ApiErrorException $e) {
                        Log::error('Stripe API Error confirm PaymentIntent:', ['message' => $e->getMessage()]);
                        return response()->json(['success' => false, 'error' => 'Erreur Stripe: ' . $e->getMessage()], 400);
                    }
                    if ($confirmedIntent->status === 'succeeded') {
                        $this->handleSuccessfulPayment($confirmedIntent, $paymentLink);
                        return response()->json(['success' => true, 'transaction_id' => $confirmedIntent->id, 'message' => 'Paiement confirmé avec succès']);
                    }
                    return response()->json(['success' => false, 'error' => 'Le paiement nécessite une action supplémentaire', 'status' => $confirmedIntent->status, 'client_secret' => $confirmedIntent->client_secret], 400);
                case 'requires_action':
                    return response()->json(['success' => false, 'requires_action' => true, 'client_secret' => $paymentIntent->client_secret, 'payment_intent_id' => $paymentIntent->id]);
                case 'requires_payment_method':
                case 'canceled':
                case 'processing':
                    return response()->json(['success' => false, 'error' => 'Paiement en cours ou échoué', 'status' => $paymentIntent->status], 400);
                default:
                    return response()->json(['success' => false, 'error' => 'Statut de paiement non géré: ' . $paymentIntent->status], 400);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error processCardPayment:', ['errors' => $e->errors()]);
            return response()->json(['success' => false, 'error' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            Log::error('Erreur processCardPayment:', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'error' => 'Une erreur est survenue lors du traitement du paiement', 'message' => config('app.debug') ? $e->getMessage() : null], 500);
        }
    }

    /**
     * Confirmer un paiement avec 3D Secure (si nécessaire)
     */
    public function confirmPayment(Request $request)
    {
        Log::info('=== DEBUT confirmPayment ===');

        try {
            $validated = $request->validate([
                'payment_intent_id' => 'required|string',
                'payment_link_id' => 'required',
                'token' => 'required|string',
            ]);

            $paymentLink = PaymentLink::where('id', $validated['payment_link_id'])
                ->where('token', $validated['token'])
                ->first();

            if (!$paymentLink) {
                return response()->json(['success' => false, 'error' => 'Lien non trouvé'], 404);
            }

            $user = $request->user() ?? $paymentLink->user;
            if (!$user) {
                return response()->json(['success' => false, 'error' => 'Non authentifié'], 401);
            }

            try {
                $paymentIntent = $this->stripe->paymentIntents->retrieve($validated['payment_intent_id']);
                $confirmedIntent = $this->stripe->paymentIntents->confirm($paymentIntent->id);
            } catch (ApiErrorException $e) {
                Log::error('Stripe API Error confirmPayment:', ['message' => $e->getMessage()]);
                return response()->json(['success' => false, 'error' => 'Erreur Stripe: ' . $e->getMessage()], 400);
            }

            Log::info('Payment Intent confirmé:', ['id' => $confirmedIntent->id, 'status' => $confirmedIntent->status]);

            if ($confirmedIntent->status === 'succeeded') {
                if ($paymentLink && $paymentLink->status !== 'succeeded') {
                    $this->handleSuccessfulPayment($confirmedIntent, $paymentLink);
                }
                return response()->json(['success' => true, 'transaction_id' => $confirmedIntent->id, 'message' => 'Paiement confirmé avec succès']);
            }

            return response()->json(['success' => false, 'error' => 'Échec de la confirmation du paiement', 'status' => $confirmedIntent->status, 'client_secret' => $confirmedIntent->client_secret], 400);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation confirmPayment:', ['errors' => $e->errors()]);
            return response()->json(['success' => false, 'error' => 'Erreur de validation', 'errors' => $e->errors()], 422);
        } catch (Exception $e) {
            Log::error('Erreur confirmPayment:', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['success' => false, 'error' => 'Erreur lors de la confirmation', 'message' => config('app.debug') ? $e->getMessage() : null], 400);
        }
    }

    /**
     * Récupérer l'état d'un paiement
     */
    public function getPaymentStatus($token)
    {
        try {
            $payment = PaymentLink::where('token', $token)->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'status' => $payment->status,
                    'payout_status' => $payment->payout_status,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'paid_at' => $payment->paid_at,
                    'payout_scheduled_at' => $payment->payout_scheduled_at,
                    'payout_processed_at' => $payment->payout_processed_at,
                    'time_remaining' => $payment->paid_at ? max(0, $payment->paid_at->addMinutes($this->getPayoutDelayMinutes())->diffInSeconds(now())) : null,
                    'is_expired' => $this->isPaymentLinkExpired($payment),
                ]
            ]);
        } catch (Exception $e) {
            Log::error('Payment status error:', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Lien de paiement non trouvé'], 404);
        }
    }

    /**
     * Récupérer les détails d'un lien de paiement
     */
    public function getPaymentDetails($token)
    {
        try {
            $paymentLink = PaymentLink::with('user')
                ->where('token', $token)
                ->where('status', 'pending')
                ->firstOrFail();

            if ($this->isPaymentLinkExpired($paymentLink)) {
                return response()->json(['success' => false, 'error' => 'Ce lien de paiement a expiré'], 410);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $paymentLink->id,
                    'amount' => $paymentLink->amount,
                    'currency' => $paymentLink->currency,
                    'description' => $paymentLink->description,
                    'token' => $paymentLink->token,
                    'created_at' => $paymentLink->created_at,
                    'expires_at' => $paymentLink->created_at->addHours(24),
                    'user' => [
                        'name' => $paymentLink->user->name ?? 'Utilisateur',
                        'email' => $paymentLink->user->email,
                    ]
                ]
            ]);
        } catch (Exception $e) {
            Log::error('Payment details error:', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Lien de paiement non trouvé'], 404);
        }
    }

    /**
     * Traiter un paiement réussi (mise à jour PaymentLink + Historique).
     * Le payout est planifié en fonction de la configuration (minutes).
     */
    private function handleSuccessfulPayment($paymentIntent, $paymentLink)
    {
        DB::beginTransaction();

        try {
            $paymentLink->update([
                'status' => 'succeeded',
                'payout_status' => 'pending_72h',
                'paid_at' => now(),
                'payout_scheduled_at' => now()->addMinutes($this->getPayoutDelayMinutes()),
                'stripe_payment_intent_id' => $paymentIntent->id,
            ]);

            Historique::create([
                'user_id' => $paymentLink->user_id,
                'transaction_id' => $paymentIntent->id,
                'account_id' => 'stripe_' . $paymentLink->user_id,
                'type' => 'card_payment',
                'group' => 'stripe_payment',
                'date' => now(),
                'purchase_date' => now(),
                'transaction_amount' => $paymentIntent->amount / 100,
                'transaction_currency_code' => strtoupper($paymentIntent->currency),
                'account_amount' => $paymentIntent->amount / 100,
                'account_currency_code' => strtoupper($paymentIntent->currency),
                'total_amount' => $paymentIntent->amount / 100,
                'payment_method' => 'card',
                'payment_provider' => 'stripe',
                'payment_reference' => $paymentIntent->id,
                'wallet_transaction' => false,
                'transaction_type' => 'incoming',
                'merchant_name' => 'Paiement par carte',
                'status' => 'completed',
                'description' => $paymentLink->description ?? 'Paiement par carte',
            ]);

            $this->sendPaymentNotification($paymentLink);

            DB::commit();

            Log::info('Paiement traité avec succès:', [
                'payment_link_id' => $paymentLink->id,
                'payment_intent_id' => $paymentIntent->id,
                'user_id' => $paymentLink->user_id,
                'amount' => $paymentIntent->amount / 100,
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Erreur handleSuccessfulPayment:', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }
    }

    /**
     * Webhook Stripe
     */
    public function stripeWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret');

        Log::info('Stripe webhook received', [
            'signature' => $sigHeader ? 'present' : 'missing',
            'payload_size' => strlen($payload),
        ]);

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (Exception $e) {
            Log::error('Stripe webhook signature verification failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        Log::info('Stripe webhook event', ['type' => $event->type, 'id' => $event->id]);

        switch ($event->type) {
            case 'payment_intent.succeeded':
                $paymentIntent = $event->data->object;
                $this->handlePaymentIntentSuccess($paymentIntent);
                break;
            case 'payment_intent.payment_failed':
                $paymentIntent = $event->data->object;
                $this->handlePaymentFailure($paymentIntent);
                break;
            case 'payment_intent.canceled':
                $paymentIntent = $event->data->object;
                $this->handlePaymentCanceled($paymentIntent);
                break;
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Traitement des PaymentIntent reçus depuis webhook
     */
    private function handlePaymentIntentSuccess($paymentIntent)
    {
        DB::beginTransaction();

        try {
            $paymentLink = PaymentLink::where('stripe_payment_intent_id', $paymentIntent->id)->first();

            if (!$paymentLink && isset($paymentIntent->metadata['payment_link_id'])) {
                $paymentLink = PaymentLink::find($paymentIntent->metadata['payment_link_id']);
            }

            if ($paymentLink && $paymentLink->status !== 'succeeded') {
                $paymentLink->update([
                    'status' => 'succeeded',
                    'payout_status' => 'pending_72h',
                    'paid_at' => now(),
                    'payout_scheduled_at' => now()->addMinutes($this->getPayoutDelayMinutes()),
                ]);

                Historique::create([
                    'user_id' => $paymentLink->user_id,
                    'transaction_id' => $paymentIntent->id,
                    'account_id' => 'stripe_' . $paymentLink->user_id,
                    'type' => 'card_payment',
                    'group' => 'stripe_payment',
                    'date' => now(),
                    'purchase_date' => now(),
                    'transaction_amount' => $paymentIntent->amount / 100,
                    'transaction_currency_code' => strtoupper($paymentIntent->currency),
                    'account_amount' => $paymentIntent->amount / 100,
                    'account_currency_code' => strtoupper($paymentIntent->currency),
                    'total_amount' => $paymentIntent->amount / 100,
                    'payment_method' => 'card',
                    'payment_provider' => 'stripe',
                    'payment_reference' => $paymentIntent->id,
                    'wallet_transaction' => false,
                    'transaction_type' => 'incoming',
                    'merchant_name' => 'Paiement par carte',
                    'status' => 'completed',
                    'description' => $paymentLink->description ?? 'Paiement par carte (webhook)',
                ]);

                $this->sendPaymentNotification($paymentLink);

                Log::info('Paiement traité via webhook:', ['payment_link_id' => $paymentLink->id, 'payment_intent_id' => $paymentIntent->id]);
            }

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error in handlePaymentIntentSuccess:', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
        }
    }

    private function handlePaymentFailure($paymentIntent)
    {
        $paymentLink = PaymentLink::where('stripe_payment_intent_id', $paymentIntent->id)->first();

        if ($paymentLink) {
            $paymentLink->update(['status' => 'failed', 'payout_status' => 'failed']);
            Log::warning('Payment failed via webhook', [
                'payment_link_id' => $paymentLink->id,
                'payment_intent_id' => $paymentIntent->id,
                'user_id' => $paymentLink->user_id,
            ]);
        }
    }

    private function handlePaymentCanceled($paymentIntent)
    {
        $paymentLink = PaymentLink::where('stripe_payment_intent_id', $paymentIntent->id)->first();

        if ($paymentLink) {
            $paymentLink->update(['status' => 'canceled']);
            Log::info('Payment canceled via webhook', ['payment_link_id' => $paymentLink->id, 'payment_intent_id' => $paymentIntent->id]);
        }
    }

    /**
     * Vérifier et traiter les transferts en attente.
     * Appelable via un cron / schedule command.
     */
    public function processScheduledPayouts()
    {
        Log::info('Processing scheduled payouts...');

        $pendingPayouts = PaymentLink::where('status', 'succeeded')
            ->where('payout_status', 'pending_72h')
            ->where('payout_scheduled_at', '<=', now())
            ->with('user')
            ->get();

        $processed = 0;

        foreach ($pendingPayouts as $payment) {
            try {
                DB::transaction(function () use ($payment, &$processed) {
                    // Find or create wallet
                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $payment->user_id],
                        ['wallet_id' => 'wallet_' . Str::random(16), 'balance' => 0, 'currency' => $payment->currency ?? 'eur']
                    );

                    $oldBalance = (float) $wallet->balance;
                    // increment balance
                    $wallet->increment('balance', $payment->amount);
                    // refresh model to get new balance
                    $wallet->refresh();
                    $newBalance = (float) $wallet->balance;

                    // update payment link payout status
                    $payment->update(['payout_status' => 'completed', 'payout_processed_at' => now()]);

                    // create historique record
                    Historique::create([
                        'user_id' => $payment->user_id,
                        'transaction_id' => 'transfer_' . $payment->id,
                        'account_id' => $wallet->wallet_id,
                        'type' => 'wallet_credit',
                        'group' => 'wallet_transfer',
                        'date' => now(),
                        'transaction_amount' => $payment->amount,
                        'transaction_currency_code' => strtoupper($payment->currency ?? 'EUR'),
                        'account_amount' => $payment->amount,
                        'account_currency_code' => strtoupper($payment->currency ?? 'EUR'),
                        'total_amount' => $payment->amount,
                        'payment_method' => 'wallet_transfer',
                        'wallet_transaction' => true,
                        'balance_before' => $oldBalance,
                        'balance_after' => $newBalance,
                        'transaction_type' => 'incoming',
                        'status' => 'completed',
                        'description' => 'Transfert depuis paiement Stripe après délai',
                    ]);

                    // Optional: send payout notification
                    $this->sendPayoutNotification($payment, $wallet);

                    $processed++;
                });
            } catch (Exception $e) {
                Log::error('Error processing payout for payment_link_id ' . $payment->id, ['error' => $e->getMessage()]);
                // continue with next payout
            }
        }

        Log::info('Done processing scheduled payouts', ['processed' => $processed]);

        return response()->json(['success' => true, 'processed' => $processed]);
    }

    /**
     * Enregistrer paiement côté client (endpoint de confirmation front -> recordSuccess)
     * Utile si tu veux forcer enregistrement côté client après confirmCardPayment
     */
    public function recordSuccess(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
            'payment_link_id' => 'required|string',
            'token' => 'required|string',
        ]);

        $paymentLink = PaymentLink::where('id', $request->payment_link_id)
            ->where('token', $request->token)
            ->first();

        if (!$paymentLink) {
            return response()->json(['success' => false, 'error' => 'Lien de paiement non trouvé'], 404);
        }

        // Vérifie si déjà enregistré
        $exists = Historique::where('payment_reference', $request->payment_intent_id)->first();
        if ($exists) {
            return response()->json(['success' => true, 'message' => 'Paiement déjà enregistré'], 200);
        }

        $historique = Historique::create([
            'user_id' => $paymentLink->user_id,
            'transaction_id' => $request->payment_intent_id,
            'account_id' => 'stripe_' . $paymentLink->user_id,
            'type' => 'card_payment',
            'group' => 'stripe_payment',
            'date' => now(),
            'purchase_date' => now(),
            'transaction_amount' => $paymentLink->amount,
            'transaction_currency_code' => strtoupper($paymentLink->currency ?? 'EUR'),
            'account_amount' => $paymentLink->amount,
            'account_currency_code' => strtoupper($paymentLink->currency ?? 'EUR'),
            'total_amount' => $paymentLink->amount,
            'transaction_type' => 'incoming',
            'status' => 'completed',
            'payment_method' => 'card',
            'payment_provider' => 'stripe',
            'payment_reference' => $request->payment_intent_id,
            'description' => $paymentLink->description ?? 'Paiement Stripe',
            'wallet_transaction' => false,
            'balance_before' => 0,
            'balance_after' => 0,
        ]);

        // schedule payout according to configured delay
        $paymentLink->update([
            'status' => 'succeeded',
            'payout_status' => 'pending_72h',
            'paid_at' => now(),
            'payout_scheduled_at' => now()->addMinutes($this->getPayoutDelayMinutes()),
        ]);

        return response()->json(['success' => true, 'message' => 'Paiement enregistré avec succès', 'historique_id' => $historique->id]);
    }

    /**
     * Envoi notification (placeholder)
     */
    private function sendPaymentNotification(PaymentLink $paymentLink)
    {
        try {
            $user = $paymentLink->user;
            Log::info('Payment notification should be sent', [
                'user_id' => $user->id ?? null,
                'email' => $user->email ?? null,
                'amount' => $paymentLink->amount,
                'currency' => $paymentLink->currency,
                'payout_scheduled_at' => $paymentLink->payout_scheduled_at,
            ]);
        } catch (Exception $e) {
            Log::error('Failed to send payment notification', ['error' => $e->getMessage(), 'payment_link_id' => $paymentLink->id ?? null]);
        }
    }

    private function sendPayoutNotification(PaymentLink $paymentLink, Wallet $wallet)
    {
        try {
            $user = $paymentLink->user;
            Log::info('Payout notification should be sent', [
                'user_id' => $user->id ?? null,
                'email' => $user->email ?? null,
                'amount' => $paymentLink->amount,
                'currency' => $paymentLink->currency,
                'new_balance' => $wallet->balance,
            ]);
        } catch (Exception $e) {
            Log::error('Failed to send payout notification', ['error' => $e->getMessage(), 'payment_link_id' => $paymentLink->id ?? null]);
        }
    }

    /**
     * Récupérer délai de payout (minutes) depuis config ou env.
     * - Par défaut 4320 (72h)
     * - Pour testing, définis PAYOUT_DELAY_MINUTES=30 dans .env ou config/payments.php
     */
    private function getPayoutDelayMinutes(): int
    {
        // Priorité config/payments.php -> env -> default property
        return (int) (config('payments.payout_delay_minutes') ?? env('PAYOUT_DELAY_MINUTES') ?? $this->defaultPayoutDelayMinutes);
    }

    private function isPaymentLinkExpired(PaymentLink $paymentLink): bool
    {
        return $paymentLink->created_at->addHours(24)->isPast();
    }

    /**
     * Récupérer ou créer client Stripe
     */
    private function getOrCreateCustomer(User $user)
    {
        if (!empty($user->stripe_customer_id)) {
            try {
                $customer = $this->stripe->customers->retrieve($user->stripe_customer_id);
                if (!empty($customer->id)) return $customer->id;
            } catch (Exception $e) {
                Log::warning('Stripe retrieve failed, recreating customer: ' . $e->getMessage());
            }
        }

        $email = $user->email ?: 'payment_' . ($user->id ?? 'u') . '_' . time() . '@example.com';
        $customer = $this->stripe->customers->create(['email' => $email, 'name' => $user->name ?? $email]);
        $user->stripe_customer_id = $customer->id;
        $user->save();

        return $customer->id;
    }
}
