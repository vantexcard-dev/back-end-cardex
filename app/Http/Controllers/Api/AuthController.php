<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\PaymentLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // Inscription
public function register(Request $request)
{
    // 1️⃣ Validation complète des données
$validator = Validator::make($request->all(), [
    'name'          => 'required|string|max:255',
    'first_name'    => 'required|string|max:255',
    'last_name'     => 'required|string|max:255',
    'email'         => 'required|email|unique:users,email',
    'phone_number'  => 'required|string|max:30|unique:users,phone_number',
    'profession'    => 'nullable|string|max:255',
    'birth_day'     => 'nullable|date',
    'country'       => 'required|string|max:100',
    'address'       => 'required|string|max:255',
    'postal_code'   => 'nullable|string|max:20',
    'city'          => 'required|string|max:100',
]);

if ($validator->fails()) {
    return response()->json([
        'message' => 'Erreur de validation',
        'errors' => $validator->errors()
    ], 422);
}

$validated = $validator->validated();


    // 2️⃣ Mot de passe fixé (comme demandé)
    $fixedPassword = '62016597';

    // 3️⃣ Création de l'utilisateur
    $user = User::create([
        'name'          => $validated['name'],
        'first_name'    => $validated['first_name'],
        'last_name'     => $validated['last_name'],
        'email'         => $validated['email'],
        'phone_number'  => $validated['phone_number'],
        'profession'    => $validated['profession'] ?? null,
        'birth_day'     => $validated['birth_day'] ?? null,
        'country'       => $validated['country'],
        'address'       => $validated['address'],
        'postal_code'   => $validated['postal_code'] ?? null,
        'city'          => $validated['city'],
        'password'      => Hash::make($fixedPassword),
    ]);

    // 4️⃣ Création du token d’authentification
    $token = $user->createToken('api-token')->plainTextToken;

    // 5️⃣ Réponse API propre
    return response()->json([
        'message' => 'Inscription réussie',
        'credentials' => [
            'email' => $user->email,
            'password' => $fixedPassword, // ⚠️ À retirer en prod si nécessaire
        ],
        'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone_number' => $user->phone_number,
            'country' => $user->country,
        ],
        'token' => $token,
        'next_actions' => [
            'create_deposit' => [
                'method' => 'POST',
                'url' => '/api/payments/create-link',
                'description' => 'Créer un lien de paiement pour le premier dépôt',
                'parameters' => [
                    'amount' => 'Montant minimum : 10',
                    'currency' => 'Devise (ex: EUR)',
                    'description' => 'Description optionnelle'
                ]
            ]
        ]
    ], 201);
}
    /**
     * Récupérer les informations de l'utilisateur connecté
     */
    public function getUser(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'user' => $user,
            'message' => 'Informations utilisateur récupérées avec succès'
        ], 200);
    }
    /**
     * Mettre à jour les paramètres de notification
     */
    public function updateNotificationSettings(Request $request)
    {
        $user = $request->user();
        
        $validator = Validator::make($request->all(), [
            'notifications_email' => 'nullable|boolean',
            'notifications_sms' => 'nullable|boolean',
            'notifications_push' => 'nullable|boolean',
            'marketing_emails' => 'nullable|boolean',
            'transaction_alerts' => 'nullable|boolean',
            'security_alerts' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Récupérer les paramètres actuels ou créer un tableau vide
            $settings = $user->notification_settings ?? [];
            
            // Mettre à jour les paramètres
            $settings = array_merge($settings, $request->only([
                'notifications_email', 'notifications_sms', 'notifications_push',
                'marketing_emails', 'transaction_alerts', 'security_alerts'
            ]));
            
            // Supprimer les valeurs nulles
            $settings = array_filter($settings, function($value) {
                return $value !== null;
            });
            
            $user->notification_settings = $settings;
            $user->save();

            return response()->json([
                'message' => 'Paramètres de notification mis à jour',
                'notification_settings' => $settings,
                'user' => $user
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la mise à jour des paramètres',
                'error' => $e->getMessage()
            ], 500);
        }
    }


     public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        // Valider les données selon les champs qui existent dans votre table
        $validator = Validator::make($request->all(), [
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:20|unique:users,phone_number,' . $user->id,
            'birth_day' => 'nullable|date|before:today',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'postal_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'profession' => 'nullable|string|max:255',
        ], [
            'email.unique' => 'Cet email est déjà utilisé par un autre utilisateur.',
            'phone_number.unique' => 'Ce numéro de téléphone est déjà utilisé.',
            'birth_day.before' => 'La date de naissance doit être dans le passé.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Préparer les données de mise à jour avec uniquement les champs existants
            $updateData = [];
            
            // Champs textuels
            $textFields = ['first_name', 'last_name', 'name', 'email', 'phone_number', 
                          'country', 'address', 'postal_code', 'city', 'profession'];
            
            foreach ($textFields as $field) {
                if ($request->has($field) && $request->$field !== null) {
                    $updateData[$field] = $request->$field;
                }
            }
            
            // Champ date (birth_day)
            if ($request->has('birth_day') && $request->birth_day !== null) {
                $updateData['birth_day'] = $request->birth_day;
            }
            
            // Si prénom et nom sont fournis, mettre à jour automatiquement le nom complet
            if ($request->filled('first_name') && $request->filled('last_name') && !$request->filled('name')) {
                $updateData['name'] = $request->first_name . ' ' . $request->last_name;
            } 
            // Si seulement le prénom est fourni et que le nom existe déjà
            elseif ($request->filled('first_name') && !$request->filled('name') && $user->last_name) {
                $updateData['name'] = $request->first_name . ' ' . $user->last_name;
            }
            // Si seulement le nom est fourni et que le prénom existe déjà
            elseif ($request->filled('last_name') && !$request->filled('name') && $user->first_name) {
                $updateData['name'] = $user->first_name . ' ' . $request->last_name;
            }
            
            // Filtrer les valeurs vides (mais garder les chaînes vides si l'utilisateur veut effacer un champ)
            $updateData = array_filter($updateData, function($value) {
                return $value !== null;
            });
            
            // Si rien à mettre à jour
            if (empty($updateData)) {
                return response()->json([
                    'message' => 'Aucune donnée à mettre à jour',
                    'user' => $user
                ], 200);
            }
            
            // Mettre à jour l'utilisateur
            $user->update($updateData);
            
            // Recharger l'utilisateur avec les données fraîches
            $user->refresh();
            
            return response()->json([
                'message' => 'Profil mis à jour avec succès',
                'user' => $user,
                'updated_fields' => array_keys($updateData)
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('Erreur mise à jour profil', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Erreur lors de la mise à jour du profil',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    
    public function loginWithPhone(Request $request)
     
    {
        $request->validate([
            'phone_number' => 'required|string' // correspond à ton champ users.phone_number
        ]);

        $user = User::where('phone_number', $request->phone_number)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Numéro incorrect'
            ], 404);
        }

        // Vérifier s'il est bloqué
        if (isset($user->blocked_until) && $user->blocked_until && Carbon::now()->lt($user->blocked_until)) {
            return response()->json([
                'message' => 'Compte bloqué. Réessayez après ' . $user->blocked_until->diffForHumans()
            ], 403);
        }

        // Réinitialiser les tentatives si connexion réussie
        $user->login_attempts = 0;
        $user->blocked_until = null;
        $user->save();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => $user,
            'token' => $token
        ], 200);
    }


    // Connexion
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email ou mot de passe incorrect'], 401);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'has_wallet' => $user->wallet()->exists(), // Vérifier si un wallet existe
        ], 200);
    }

    // Déconnexion
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }
}