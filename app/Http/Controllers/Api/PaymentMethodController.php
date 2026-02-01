<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserPaymentMethod;

class PaymentMethodController extends Controller
{
    /**
     * GET /api/payment-methods/{country}
     */
    public function byCountry(string $country)
    {
        $allowedCountries = ['Benin', 'Togo', 'Ivory Coast'];

        if (!in_array($country, $allowedCountries)) {
            return response()->json([
                'success' => false,
                'message' => 'Country not supported',
            ], 422);
        }

        $methods = UserPaymentMethod::where('country', $country)
            ->where('is_active', true)
            ->orderBy('payment_method_name')
            ->get([
                'payment_method_id',
                'payment_method_name',
                'payment_method_logo',
                'payment_method_color',
                'fees',
                'min_amount',
                'max_amount',
                'url_checkout',
                'url_payout',
            ]);

        return response()->json([
            'success' => true,
            'country' => $country,
            'methods' => $methods,
        ]);
    }
}
