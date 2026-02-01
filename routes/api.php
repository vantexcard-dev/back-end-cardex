<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PayoutController;

Route::get('/hello', function () {
    return ['message' => 'Hello API'];
});

Route::prefix('payouts')->group(function () {
    // 1️⃣ Récupérer les méthodes de paiement selon le pays
    Route::post('/request', [PayoutController::class, 'payoutRequest']); // POST attendu par ton RN

    // 2️⃣ Exécuter un retrait (payout)
    Route::post('/execute', [PayoutController::class, 'executePayout']); 

    // 3️⃣ Vérifier le statut d'une transaction
    Route::get('/status', [PayoutController::class, 'checkStatus']);
});

Route::post('/payments/request', [PaymentController::class, 'requestPayment']);
Route::get('/payments/status', [PaymentController::class, 'getPaymentStatu']);

Route::get(
    '/payment-methods/{country}',
    [PaymentMethodController::class, 'byCountry']
);

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);
Route::post('/login-phone', [AuthController::class, 'loginWithPhone']);

// Routes protégées par Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/notification-settings', [AuthController::class, 'updateNotificationSettings']);
    Route::post('/user/deactivate', [AuthController::class, 'deactivateAccount']);
    Route::get('/user', [AuthController::class, 'getUser']);

});
Route::post('/payments/record-success', [PaymentController::class, 'recordSuccess']);

Route::prefix('payments')->group(function () {
    
    // Webhook Stripe (obligatoire public)
    Route::post('/webhook/stripe', [PaymentController::class, 'stripeWebhook']);

    // Pages publiques
    Route::post('/create-intent', [PaymentController::class, 'createPaymentIntent']);
    Route::post('/process-card', [PaymentController::class, 'processCardPayment']);
    Route::post('/confirm-payment', [PaymentController::class, 'confirmPayment']);

    Route::get('/details/{token}', [PaymentController::class, 'getPaymentDetails']);
    Route::get('/status/{token}', [PaymentController::class, 'getPaymentStatus']);
    Route::get('/process-payouts', [PaymentController::class, 'processScheduledPayouts']);
    Route::get('/test-payouts', [PaymentController::class, 'processScheduledPayouts']);

    // Seulement celles-ci sont protégées :
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/create-link', [PaymentController::class, 'createPaymentLink']);
        Route::post('/process-payouts', [PaymentController::class, 'processScheduledPayouts']);
        
    });
});
