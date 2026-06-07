<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function initiate(Request $request): JsonResponse
    {
        // Validation séparée selon la méthode
        $request->validate([
            'method' => 'required|in:mtn_momo,orange_money,cash',
            'amount' => 'required|integer|min:100',
            'order_id' => 'nullable|integer|exists:orders,id', 
            'service_request_id' => 'nullable|integer', // (Tu pourras ajouter |exists:service_requests,id plus tard si nécessaire)
        ]);

        // Valider order_id ou service_request_id
        if (!$request->order_id && !$request->service_request_id) {
            return response()->json([
                'success' => false,
                'message' => 'order_id ou service_request_id requis',
            ], 422);
        }

        // Valider le téléphone uniquement pour Mobile Money
        if (in_array($request->method, ['mtn_momo', 'orange_money'])) {
            $request->validate([
                'phone' => ['required', 'regex:/^(\+?237)?6[5-9]\d{7}$/'],
            ]);
        }

        // ── CASH — Traitement direct ──────────────────────────
        if ($request->method === 'cash') {
            $payment = Payment::create([
                'order_id'           => $request->order_id,
                'service_request_id' => $request->service_request_id,
                'amount'             => $request->amount,
                'method'             => 'cash',
                'status'             => 'pending',
            ]);

            // Confirmer la commande directement
            if ($request->order_id) {
                $order = Order::find($request->order_id);
                if ($order) {
                    $order->update(['status' => 'confirmed']);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Commande confirmée. Paiement à la livraison.',
                'data'    => [
                    'payment_id'     => $payment->id,
                    'status'         => 'pending',
                    'method'         => 'cash',
                    'transaction_ref' => null,
                ],
            ]);
        }

        // ── MOBILE MONEY — Via Notchpay ───────────────────────
        try {
            $result = $this->paymentService->initiate([
                'order_id'           => $request->order_id,
                'service_request_id' => $request->service_request_id,
                'amount'             => $request->amount,
                'method'             => $request->method,
                'phone'              => $request->phone,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paiement initié. Confirmez sur votre téléphone.',
                'data'    => $result,
            ]);

        } catch (\Exception $e) {
            Log::error('Payment error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur de paiement : ' . $e->getMessage(),
            ], 500);
        }
    }

    public function webhook(Request $request): JsonResponse
    {
        $signature = $request->header('X-Notch-Signature');
        $payload   = $request->getContent();
        $expected  = hash_hmac('sha256', $payload, config('services.notchpay.hash'));

        if (!hash_equals($expected, $signature ?? '')) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $data = $request->all();

        if (($data['event'] ?? '') === 'payment.complete') {
            $payment = Payment::where(
                'transaction_ref',
                $data['transaction']['reference'] ?? ''
            )->first();

            if ($payment) {
                $payment->update([
                    'status'  => 'success',
                    'paid_at' => now(),
                ]);

                if ($payment->order_id) {
                    Order::find($payment->order_id)?->update(['status' => 'confirmed']);
                }
            }
        }

        return response()->json(['message' => 'OK']);
    }

    public function status(int $paymentId): JsonResponse
    {
        $payment = Payment::findOrFail($paymentId);
        return response()->json(['success' => true, 'data' => $payment]);
    }

    private function notifyPartner(int $orderId): void
    {
        // TODO: Envoyer notification push au partenaire via Pusher
    }
}
