<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Inscription / Register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Créer l'utilisateur
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'phone'    => $request->phone,
            'password' => Hash::make($request->password),
            'role'     => 'client', // Toujours client depuis l'app mobile
        ]);

        // Créer le profil client associé
        Client::create(['user_id' => $user->id]);

        // Générer le token Sanctum
        $token = $user->createToken('holla-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Compte créé avec succès / Account created successfully',
            'data'    => [
                'user'  => $this->formatUser($user),
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Connexion / Login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Vérifier les credentials
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'success' => false,
                'message' => 'Email ou mot de passe incorrect / Invalid credentials',
            ], 401);
        }

        $user = Auth::user();

        // Vérifier que le compte est actif
        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Compte désactivé. Contactez le support HOLLA.',
            ], 403);
        }

        // Révoquer les anciens tokens (optionnel — un seul appareil à la fois)
        // $user->tokens()->delete();

        // Sauvegarder le push token si fourni
        if ($request->push_token) {
            $user->update(['push_token' => $request->push_token]);
        }

        $token = $user->createToken('holla-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Connexion réussie / Login successful',
            'data'    => [
                'user'  => $this->formatUser($user),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Déconnexion / Logout
     */
    public function logout(Request $request): JsonResponse
    {
        // Révoquer le token actuel
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Déconnexion réussie / Logout successful',
        ]);
    }

    /**
     * Profil utilisateur connecté / Current user profile
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Profil récupéré / Profile retrieved',
            'data'    => $this->formatUser($request->user()),
        ]);
    }

    /**
     * Formater l'utilisateur pour la réponse API
     */
    private function formatUser(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'role'       => $user->role,
            'avatar'     => $user->avatar,
            'is_active'  => $user->is_active,
            'created_at' => $user->created_at,
        ];
    }
}
