<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentViewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PdfController;


Route::get('/', function () {
    return view('welcome');
});

Route::prefix('payments')->group(function () {
    Route::post('/create-link', [PaymentController::class, 'createPaymentLink']);
    Route::get('/status/{token}', [PaymentController::class, 'getPaymentStatus']);
    Route::post('/webhook/stripe', [PaymentController::class, 'stripeWebhook']);
    Route::post('/process-payouts', [PaymentController::class, 'processScheduledPayouts']); // Pour déclenchement manuel
    Route::post('/create-intent', [PaymentController::class, 'createPaymentIntent']);
    Route::post('/process-card', [PaymentController::class, 'processCardPayment']);
    Route::post('/confirm-payment', [PaymentController::class, 'confirmPayment']);
});


// Routes de paiement visuelles
Route::get('/certificat/pdf', [PdfController::class, 'certificat']);


Route::get('/pay/{token}', [PaymentViewController::class, 'showPaymentForm'])
    ->name('payment.form');

Route::get('/payment/success/{token}', [PaymentViewController::class, 'success'])
    ->name('payment.success');

Route::get('/payment/cancel/{token}', [PaymentViewController::class, 'cancel'])
    ->name('payment.cancel');