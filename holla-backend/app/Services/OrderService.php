<?php

namespace App\Services;

use App\Models\DeliveryAgent;
use App\Models\Order;

class OrderService
{
    /**
     * Notifier le partenaire d'une nouvelle commande
     */
    public function notifyPartner(Order $order): void
    {
        // TODO: Pusher broadcast + Expo push notification
        // event(new OrderCreated($order));
    }

    /**
     * Affecter automatiquement le meilleur livreur disponible
     * Algorithme basique MVP — score composite distance + rating
     */
    public function assignDeliveryAgent(Order $order): ?DeliveryAgent
    {
        if (!$order->delivery_lat || !$order->delivery_lng) {
            return null;
        }

        $agents = DeliveryAgent::where('is_available', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        if ($agents->isEmpty()) return null;

        // Score composite : distance (60%) + rating (40%)
        $best = $agents->map(function ($agent) use ($order) {
            $distance = $agent->distanceFrom(
                $order->delivery_lat,
                $order->delivery_lng
            );

            $score = ($distance * 0.6) + ((5 - $agent->rating) * 0.4);

            return ['agent' => $agent, 'score' => $score, 'distance' => $distance];
        })
        ->filter(fn($a) => $a['distance'] <= 10) // Max 10km
        ->sortBy('score')
        ->first();

        if (!$best) return null;

        $agent = $best['agent'];

        // Assigner et marquer comme occupé
        $order->update(['delivery_agent_id' => $agent->id]);
        $agent->update(['is_available' => false]);

        return $agent;
    }

    /**
     * Calculer les frais de livraison selon la distance
     */
    public function calculateDeliveryFee(float $distanceKm): int
    {
        // Grille tarifaire HOLLA (en FCFA)
        return match(true) {
            $distanceKm <= 2  => 300,
            $distanceKm <= 5  => 500,
            $distanceKm <= 10 => 800,
            $distanceKm <= 20 => 1200,
            default           => 2000,
        };
    }
}
