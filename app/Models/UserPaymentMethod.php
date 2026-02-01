<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPaymentMethod extends Model
{
    protected $fillable = [
        'country',
        'payment_method_id',
        'payment_method_name',
        'payment_method_logo',
        'payment_method_color',
        'fees',
        'min_amount',
        'max_amount',
        'url_checkout',
        'url_payout',
        'is_active',
    ];
}
