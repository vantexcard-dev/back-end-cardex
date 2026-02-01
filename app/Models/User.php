<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // ← Ajoutez cette ligne
use Illuminate\Database\Eloquent\Relations\HasOne; // Assurez-vous que cette ligne est présente

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable; // ← Ajoutez HasApiTokens ici
/**
     * Relation avec le wallet (un utilisateur a un wallet)
     * AJOUTEZ CETTE MÉTHODE
     */
    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /**
     * Relation avec les liens de paiement
     * AJOUTEZ AUSSI CETTE MÉTHODE
     */
    public function paymentLinks()
    {
        return $this->hasMany(PaymentLink::class);
    }
    /**
     * Les attributs assignables en masse.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'birth_day',
        'country',
        'address',
        'postal_code',
        'city',
        'phone_number',
        'profession',
        'email',
        'password',
    ];

    /**
     * Les attributs cachés pour la sérialisation.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Les attributs qui doivent être castés.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'birth_day' => 'date', // ← Optionnel : si vous voulez caster birth_day en date
    ];
public static function boot()
{
    parent::boot();

    static::created(function ($user) {
        // Créer un PaymentLink COMPLET avec toutes les données requises
        \App\Models\PaymentLink::create([
            'user_id' => $user->id,
            'amount' => 0, // Montant par défaut
            'currency' => 'eur', // Devise par défaut
            'status' => 'pending',
            'payout_status' => 'pending_72h',
            'description' => 'Lien de paiement créé automatiquement',
            'metadata' => [
                'auto_created' => true,
                'user_email' => $user->email,
                'created_at' => now()->toIso8601String(),
            ],
        ]);
    });
}

}