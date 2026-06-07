<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerDashboardController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private NotificationService $notificationService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        $today = now()->startOfDay();

        return response()->json([
            'success' => true,
            'data'    => [
                'orders_today'    => Order::where('partner_id', $partner->id)->whereDate('created_at', today())->count(),
                'revenue_today'   => Order::where('partner_id', $partner->id)->whereDate('created_at', today())->where('status', 'delivered')->sum('total_amount'),
                'pending_orders'  => Order::where('partner_id', $partner->id)->where('status', 'pending')->count(),
                'rating'          => $partner->rating,
                'total_orders'    => Order::where('partner_id', $partner->id)->count(),
            ],
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        $orders = Order::with(['client.user', 'items.product', 'deliveryAgent.user'])
            ->where('partner_id', $partner->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $orders->items(),
        ]);
    }

    public function showOrder(Request $request, int $id): JsonResponse
    {
        $partner = $request->user()->partner;
        $order = Order::with(['client.user', 'items.product'])->where('partner_id', $partner->id)->findOrFail($id);
        return response()->json(['success' => true, 'data' => $order]);
    }

    public function confirmOrder(Request $request, int $id): JsonResponse
    {
        $partner  = $request->user()->partner;
        $order    = Order::where('partner_id', $partner->id)->where('status', 'pending')->findOrFail($id);
        $order->update(['status' => 'confirmed']);

        // Notifier le client
        $this->notificationService->orderConfirmed($order->client->user);

        // Chercher un livreur
        $this->orderService->assignDeliveryAgent($order);

        return response()->json(['success' => true, 'message' => 'Commande confirmée', 'data' => $order]);
    }

    public function rejectOrder(Request $request, int $id): JsonResponse
    {
        $partner = $request->user()->partner;
        $order   = Order::where('partner_id', $partner->id)->where('status', 'pending')->findOrFail($id);
        $order->update(['status' => 'cancelled']);
        return response()->json(['success' => true, 'message' => 'Commande refusée']);
    }

    public function orderReady(Request $request, int $id): JsonResponse
    {
        $partner = $request->user()->partner;
        $order   = Order::where('partner_id', $partner->id)->where('status', 'confirmed')->findOrFail($id);
        $order->update(['status' => 'preparing']);
        $this->notificationService->orderPreparing($order->client->user);
        return response()->json(['success' => true, 'message' => 'Commande en préparation']);
    }

    public function products(Request $request): JsonResponse
    {
        $partner  = $request->user()->partner;
        $products = $partner->products()->latest()->get();
        return response()->json(['success' => true, 'data' => $products]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'price'       => 'required|integer|min:100',
            'description' => 'nullable|string',
            'category'    => 'nullable|string',
            'is_available'=> 'boolean',
        ]);

        $partner = $request->user()->partner;
        $product = $partner->products()->create($request->only('name', 'price', 'description', 'category', 'is_available'));
        return response()->json(['success' => true, 'data' => $product], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $partner = $request->user()->partner;
        $product = Product::where('partner_id', $partner->id)->findOrFail($id);
        $product->update($request->only('name', 'price', 'description', 'category', 'is_available'));
        return response()->json(['success' => true, 'data' => $product]);
    }

    public function destroyProduct(Request $request, int $id): JsonResponse
    {
        $partner = $request->user()->partner;
        Product::where('partner_id', $partner->id)->findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Produit supprimé']);
    }

    public function analytics(Request $request): JsonResponse
    {
        $partner = $request->user()->partner;

        $last30 = now()->subDays(30);

        $dailyRevenue = Order::where('partner_id', $partner->id)
            ->where('status', 'delivered')
            ->where('created_at', '>=', $last30)
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as revenue, COUNT(*) as orders')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $topProducts = \App\Models\OrderItem::whereHas('order', fn($q) => $q->where('partner_id', $partner->id)->where('created_at', '>=', $last30))
            ->selectRaw('product_id, SUM(quantity) as total_sold')
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'daily_revenue' => $dailyRevenue,
                'top_products'  => $topProducts,
                'total_revenue' => $dailyRevenue->sum('revenue'),
                'total_orders'  => $dailyRevenue->sum('orders'),
            ],
        ]);
    }
}
