<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    private string $baseUrl = 'https://api.notchpay.co';

    public function initiate(array $data): array
    {
        $reference = 'HOLLA-' . strtoupper(Str::random(10));

        // Créer le paiement en base
        $payment = Payment::create([
            'order_id'           => $data['order_id'] ?? null,
            'service_request_id' => $data['service_request_id'] ?? null,
            'amount'             => $data['amount'],
            'method'             => $data['method'],
            'status'             => 'pending',
            'phone'              => $data['phone'],
            'transaction_ref'    => $reference,
        ]);

        // Si pas de clé Notchpay configurée → mode sandbox local
        $publicKey = config('services.notchpay.public_key');
        if (empty($publicKey) || str_ends_with($publicKey, '.')) {
            Log::info('Notchpay sandbox mode — clé non configurée');

            // Simuler un succès en sandbox
            return [
                'payment_id'      => $payment->id,
                'transaction_ref' => $reference,
                'status'          => 'pending',
                'sandbox'         => true,
                'message'         => 'Mode sandbox — paiement simulé',
            ];
        }

        // Appel réel Notchpay
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $publicKey,
            'Content-Type'  => 'application/json',
        ])->post("{$this->baseUrl}/payments", [
            'amount'      => $data['amount'],
            'currency'    => 'XAF',
            'phone'       => $data['phone'],
            'reference'   => $reference,
            'description' => 'Paiement HOLLA #' . ($data['order_id'] ?? $data['service_request_id']),
            'callback'    => config('app.url') . '/api/v1/payments/webhook',
        ]);

        if (!$response->successful()) {
            $payment->update(['status' => 'failed']);
            $error = $response->json('message') ?? 'Erreur Notchpay';
            throw new \Exception($error);
        }

        return [
            'payment_id'      => $payment->id,
            'transaction_ref' => $reference,
            'status'          => 'pending',
            'message'         => 'Confirmez le paiement sur votre téléphone',
        ];
    }


    /**
     * Vérifier le statut d'un paiement
     */
    public function verify(string $reference): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.notchpay.public_key'),
        ])->get("{$this->baseUrl}/payments/{$reference}");

        return $response->json();
    }
}
