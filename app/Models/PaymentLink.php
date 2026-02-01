<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'stripe_payment_intent_id',
        'stripe_checkout_session_id',
        'stripe_payment_link_id',
        'token',
        'amount',           // DOIT être dans fillable
        'currency',         // DOIT être dans fillable
        'status',
        'payout_status',
        'paid_at',
        'payout_scheduled_at',
        'payout_processed_at',
        'metadata',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'payout_scheduled_at' => 'datetime',
        'payout_processed_at' => 'datetime',
        'metadata' => 'array',
    ];

    // AJOUTER CE BLOC - Valeurs par défaut
    protected $attributes = [
        'amount' => 0,
        'currency' => 'eur',
        'status' => 'pending',
        'payout_status' => 'pending_72h',
    ];

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Générer un token unique si vide
            if (empty($model->token)) {
                $model->token = Str::random(32);
            }
            
            // S'assurer que les valeurs critiques ne sont pas NULL
            if (is_null($model->amount)) {
                $model->amount = 0;
            }
            if (empty($model->currency)) {
                $model->currency = 'eur';
            }
            if (empty($model->status)) {
                $model->status = 'pending';
            }
            if (empty($model->payout_status)) {
                $model->payout_status = 'pending_72h';
            }
        });
    }

    /**
     * Relation avec l'utilisateur
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}