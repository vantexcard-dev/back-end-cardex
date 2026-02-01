<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PayoutController extends Controller
{
    // 1. Récupérer les méthodes de paiement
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

    // 2. Exécuter un retrait
    public function executePayout(Request $request)
    {
        $request->validate([
            'country' => 'required|string',
            'payment_method_id' => 'required|string',
            'amount' => 'required|numeric|min:2000',
            'phoneNumber' => 'required|string',
            'network' => 'required|string',
            'motif' => 'nullable|string'
        ]);

        $payoutData = [
            'country' => $request->country,
            'payment_method_id' => $request->payment_method_id,
            'amount' => $request->amount,
            'phone_number' => $request->phoneNumber,
            'network' => $request->network,
            'motif' => $request->motif ?? 'Retrait utilisateur',
        ];

        $response = Http::post('https://api.feexpay.me/api/payouts/public/transfer/global', $payoutData);

        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'data' => $response->json()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $response->json('message') ?? 'Erreur lors du retrait'
        ], 500);
    }

    // 3. Vérifier le statut d'une transaction
public function checkStatus(Request $request)
{
    $request->validate([
        'reference' => 'required|string'
    ]);

    $url = 'https://api.feexpay.me/api/payouts/status/public/' . $request->reference;

    try {
        $response = Http::withToken(env('FEEXPAY_API_TOKEN'))
            ->get($url);

        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'status' => $response->json('status')
            ]);
        }

        return response()->json([
            'success' => false,
            'status' => 'failed',
            'error' => $response->body()
        ], 500);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'status' => 'failed',
            'error' => $e->getMessage()
        ], 500);
    }
}

}
