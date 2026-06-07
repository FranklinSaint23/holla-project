<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function dashboard(Request $request): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;
        return response()->json([
            'success' => true,
            'data' => [
                'is_available'      => $agent->is_available,
                'total_deliveries'  => $agent->total_deliveries,
                'rating'            => $agent->rating,
                'active_order'      => Order::with(['partner', 'client.user'])
                    ->where('delivery_agent_id', $agent->id)
                    ->where('status', 'in_delivery')
                    ->first(),
            ],
        ]);
    }

    public function availableOrders(Request $request): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;

        // Commandes prêtes sans livreur dans un rayon de 10km
        $orders = Order::with(['partner', 'client.user', 'items'])
            ->where('status', 'preparing')
            ->whereNull('delivery_agent_id')
            ->get()
            ->filter(function ($order) use ($agent) {
                if (!$agent->latitude || !$order->partner->latitude) return true;
                return $agent->distanceFrom($order->partner->latitude, $order->partner->longitude) <= 10;
            })->values();

        return response()->json(['success' => true, 'data' => $orders]);
    }

    public function acceptOrder(Request $request, int $id): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;

        $order = Order::where('status', 'preparing')
            ->whereNull('delivery_agent_id')
            ->findOrFail($id);

        $order->update([
            'delivery_agent_id' => $agent->id,
            'status'            => 'in_delivery',
        ]);
        $agent->update(['is_available' => false]);

        $this->notificationService->deliveryAssigned($order->client->user, $request->user()->name);

        return response()->json(['success' => true, 'message' => 'Mission acceptée', 'data' => $order]);
    }

    public function pickupOrder(Request $request, int $id): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;
        $order = Order::where('delivery_agent_id', $agent->id)->findOrFail($id);
        $order->update(['status' => 'in_delivery']);
        return response()->json(['success' => true, 'message' => 'Prise en charge confirmée']);
    }

    public function deliverOrder(Request $request, int $id): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;
        $order = Order::where('delivery_agent_id', $agent->id)->findOrFail($id);

        $order->update(['status' => 'delivered']);
        $agent->update([
            'is_available'     => true,
            'total_deliveries' => $agent->total_deliveries + 1,
        ]);

        $this->notificationService->orderDelivered($order->client->user);

        return response()->json(['success' => true, 'message' => '🎉 Livraison confirmée !']);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $agent = $request->user()->deliveryAgent;
        $agent->update([
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        // Broadcaster la position aux clients concernés
        // broadcast(new DeliveryLocationUpdated($agent));

        return response()->json(['success' => true]);
    }

    public function toggleAvailability(Request $request): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;
        $agent->update(['is_available' => !$agent->is_available]);
        return response()->json([
            'success'      => true,
            'is_available' => $agent->is_available,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $agent  = $request->user()->deliveryAgent;
        $orders = Order::with(['partner', 'client.user'])
            ->where('delivery_agent_id', $agent->id)
            ->where('status', 'delivered')
            ->latest()
            ->paginate(20);
        return response()->json(['success' => true, 'data' => $orders->items()]);
    }

    public function earnings(Request $request): JsonResponse
    {
        $agent = $request->user()->deliveryAgent;

        $earnings = Order::where('delivery_agent_id', $agent->id)
            ->where('status', 'delivered')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as deliveries, SUM(delivery_fee * 0.7) as earned')
            ->groupBy('date')
            ->orderByDesc('date')
            ->take(30)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'daily'       => $earnings,
                'total_earned'=> $earnings->sum('earned'),
                'total_count' => $agent->total_deliveries,
            ],
        ]);
    }
}
