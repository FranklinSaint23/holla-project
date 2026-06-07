<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    private string $expoUrl = 'https://exp.host/--/api/v2/push/send';

    /**
     * Envoyer une notification push Expo à un utilisateur
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        if (!$user->push_token) return;

        $this->send([
            'to'    => $user->push_token,
            'title' => $title,
            'body'  => $body,
            'data'  => $data,
            'sound' => 'default',
        ]);
    }

    /**
     * Notifications prédéfinies pour les événements HOLLA
     */
    public function orderConfirmed(User $client): void
    {
        $this->sendToUser(
            $client,
            '✅ Commande confirmée',
            'Votre commande a été confirmée par le restaurant',
            ['screen' => 'orders']
        );
    }

    public function orderPreparing(User $client): void
    {
        $this->sendToUser(
            $client,
            '👨‍🍳 En préparation',
            'Votre commande est en cours de préparation',
            ['screen' => 'orders']
        );
    }

    public function deliveryAssigned(User $client, string $agentName): void
    {
        $this->sendToUser(
            $client,
            '🛵 Livreur assigné',
            "{$agentName} est en route pour votre commande",
            ['screen' => 'tracking']
        );
    }

    public function orderDelivered(User $client): void
    {
        $this->sendToUser(
            $client,
            '🎉 Commande livrée !',
            'Votre commande a été livrée. Bon appétit !',
            ['screen' => 'orders']
        );
    }

    public function newOrderForPartner(User $partner): void
    {
        $this->sendToUser(
            $partner,
            '🔔 Nouvelle commande !',
            'Vous avez reçu une nouvelle commande',
            ['screen' => 'partner_orders']
        );
    }

    /**
     * Envoi HTTP vers l'API Expo
     */
    private function send(array $payload): void
    {
        try {
            Http::post($this->expoUrl, $payload);
        } catch (\Exception $e) {
            // Ne pas bloquer si la notification échoue
            Log::warning('Push notification failed: ' . $e->getMessage());
        }
    }
}
