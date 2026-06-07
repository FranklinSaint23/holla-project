<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\PartnerController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\Client\ServiceRequestController;
use App\Http\Controllers\Partner\PartnerDashboardController;
use App\Http\Controllers\Delivery\DeliveryController;
use App\Http\Controllers\Admin\AdminController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| HOLLA API Routes — v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ─────────────────────────────────────────────────────────
    // ROUTES PUBLIQUES — Pas d'authentification requise
    // ─────────────────────────────────────────────────────────

    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);
    });

    // Webhook Notchpay — Doit être public (pas de token)
    Route::post('payments/webhook', [PaymentController::class, 'webhook']);

    // Health check — Pour le monitoring
    Route::get('health', function () {
        try {
            DB::connection()->getPdo();
            $dbStatus = 'ok';
        } catch (\Exception $e) {
            $dbStatus = 'error';
        }

        return response()->json([
            'status'    => $dbStatus === 'ok' ? 'healthy' : 'unhealthy',
            'database'  => $dbStatus,
            'timestamp' => now()->toISOString(),
            'version'   => '1.0.0',
            'app'       => 'HOLLA API',
        ], $dbStatus === 'ok' ? 200 : 503);
    });

    // ─────────────────────────────────────────────────────────
    // ROUTES PROTÉGÉES — Token Sanctum requis
    // ─────────────────────────────────────────────────────────

    Route::middleware('auth:sanctum')->group(function () {

        // Auth communes
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me',      [AuthController::class, 'me']);
        });

        // ─── CLIENT ──────────────────────────────────────────
        Route::middleware('role:client')
             ->prefix('client')
             ->group(function () {

            // Partenaires
            Route::get('partners',                     [PartnerController::class, 'index']);
            Route::get('partners/{id}',               [PartnerController::class, 'show']);
            Route::get('partners/{id}/products',      [PartnerController::class, 'products']);

            // Commandes
            Route::get('orders',        [OrderController::class, 'index']);
            Route::post('orders',       [OrderController::class, 'store']);
            Route::get('orders/{id}',   [OrderController::class, 'show']);
            Route::delete('orders/{id}',[OrderController::class, 'destroy']);

            // Demandes de service
            Route::get('service-requests',        [ServiceRequestController::class, 'index']);
            Route::post('service-requests',       [ServiceRequestController::class, 'store']);
            Route::get('service-requests/{id}',   [ServiceRequestController::class, 'show']);

            // Prestataires
            Route::get('providers', [ServiceRequestController::class, 'providers']);

            // Push token
            Route::post('push-token', function (\Illuminate\Http\Request $request) {
                $request->user()->update(['push_token' => $request->push_token]);
                return response()->json(['success' => true]);
            });
        });

        // ─── PAIEMENTS ───────────────────────────────────────
        Route::middleware('role:client')->prefix('payments')->group(function () {
            Route::post('initiate',         [PaymentController::class, 'initiate']);
            Route::get('{id}/status',       [PaymentController::class, 'status']);
        });

        // ─── PARTENAIRE ──────────────────────────────────────
        Route::middleware('role:partner')
             ->prefix('partner')
             ->group(function () {

            Route::get('dashboard',              [PartnerDashboardController::class, 'dashboard']);
            Route::get('orders',                 [PartnerDashboardController::class, 'orders']);
            Route::get('orders/{id}',            [PartnerDashboardController::class, 'showOrder']);
            Route::put('orders/{id}/confirm',    [PartnerDashboardController::class, 'confirmOrder']);
            Route::put('orders/{id}/reject',     [PartnerDashboardController::class, 'rejectOrder']);
            Route::put('orders/{id}/ready',      [PartnerDashboardController::class, 'orderReady']);
            Route::get('products',               [PartnerDashboardController::class, 'products']);
            Route::post('products',              [PartnerDashboardController::class, 'storeProduct']);
            Route::put('products/{id}',          [PartnerDashboardController::class, 'updateProduct']);
            Route::delete('products/{id}',       [PartnerDashboardController::class, 'destroyProduct']);
            Route::get('analytics',              [PartnerDashboardController::class, 'analytics']);
        });

        // ─── LIVREUR ─────────────────────────────────────────
        Route::middleware('role:delivery')
             ->prefix('delivery')
             ->group(function () {

            Route::get('dashboard',              [DeliveryController::class, 'dashboard']);
            Route::get('available-orders',       [DeliveryController::class, 'availableOrders']);
            Route::put('orders/{id}/accept',     [DeliveryController::class, 'acceptOrder']);
            Route::put('orders/{id}/pickup',     [DeliveryController::class, 'pickupOrder']);
            Route::put('orders/{id}/delivered',  [DeliveryController::class, 'deliverOrder']);
            Route::put('location',               [DeliveryController::class, 'updateLocation']);
            Route::put('availability',           [DeliveryController::class, 'toggleAvailability']);
            Route::get('history',                [DeliveryController::class, 'history']);
            Route::get('earnings',               [DeliveryController::class, 'earnings']);
        });

        // ─── ADMIN ───────────────────────────────────────────
        Route::middleware('role:admin')
             ->prefix('admin')
             ->group(function () {

            Route::get('dashboard',          [AdminController::class, 'dashboard']);
            Route::get('users',              [AdminController::class, 'users']);
            Route::get('users/{id}',         [AdminController::class, 'showUser']);
            Route::put('users/{id}/suspend', [AdminController::class, 'suspendUser']);
            Route::put('users/{id}/activate',[AdminController::class, 'activateUser']);
            Route::get('orders',             [AdminController::class, 'orders']);
            Route::get('payments',           [AdminController::class, 'payments']);
            Route::get('analytics',          [AdminController::class, 'analytics']);
        });
    });
});
