<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Historique extends Model
{
    use HasFactory;

    protected $table = 'historiques';

    protected $fillable = [
        'user_id',
        'transaction_id',
        'account_id',
        'card_id',
        'type',
        'group',
        'date',
        'purchase_date',
        'transaction_amount',
        'transaction_currency_code',
        'account_amount',
        'account_currency_code',
        'total_amount',
        'exchange_rate',
        'amount_xof',
        'amount_formatted',
        'payment_method',
        'payment_provider',
        'payment_reference',
        'wallet_transaction',
        'balance_before',
        'balance_after',
        'transaction_type',
        'merchant_name',
        'merchant_category_code',
        'merchant_id',
        'merchant_city',
        'merchant_country_code',
        'terminal_id',
        'status',
        'response',
        'response_code',
        'is_reversal',
        'is_declined',
        'is_cleared',
        'description',
        'sub_type',
        'masked_card_number',
        'original_authorization_id',
        'enriched_merchant_data',
        'sender_name',
        'has_payment_document_files',
        'has_payment_notes',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'date' => 'datetime',
        'purchase_date' => 'datetime',
        'transaction_amount' => 'decimal:2',
        'account_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:4',
        'amount_xof' => 'decimal:0',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'wallet_transaction' => 'boolean',
        'is_reversal' => 'boolean',
        'is_declined' => 'boolean',
        'is_cleared' => 'boolean',
        'has_payment_document_files' => 'boolean',
        'has_payment_notes' => 'boolean',
        'enriched_merchant_data' => 'array', // cast JSON en tableau
    ];

    // Relation avec User
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
