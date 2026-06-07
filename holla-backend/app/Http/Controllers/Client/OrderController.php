<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    /**
     * Liste des commandes du client connecté
     */
    public function index(Request $request): JsonResponse
    {
        $client = $request->user()->client;

        // Correction de deliveryAgent.user vers delivery_agent.user
        $orders = Order::with(['partner', 'items.product', 'delivery_agent.user'])
            ->where('client_id', $client->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $orders->items(),
            'meta'    => [
                'page'     => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total'    => $orders->total(),
            ],
        ]);
    }

    /**
     * Créer une commande
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $client = $request->user()->client;

        // Idempotence — éviter les doublons en cas de réseau instable
        if ($request->idempotency_key) {
            $existing = Order::where('idempotency_key', $request->idempotency_key)->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'message' => 'Commande déjà créée / Order already exists',
                    'data'    => $existing->load(['partner', 'items.product']),
                ], 200);
            }
        }

        // Vérifier que le partenaire est ouvert
        $partner = Partner::findOrFail($request->partner_id);
        if (!$partner->is_open) {
            return response()->json([
                'success' => false,
                'message' => 'Ce partenaire est actuellement fermé',
            ], 422);
        }

        // Calculer le total et vérifier les produits
        $total = 0;
        $items = [];

        foreach ($request->items as $item) {
            $product = Product::where('id', $item['product_id'])
                ->where('partner_id', $request->partner_id)
                ->where('is_available', true)
                ->first();

            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => "Produit {$item['product_id']} non disponible",
                ], 422);
            }

            $total += $product->price * $item['quantity'];
            $items[] = [
                'product'  => $product,
                'quantity' => $item['quantity'],
            ];
        }

        // Vérifier le montant minimum
        if ($partner->min_order && $total < $partner->min_order) {
            return response()->json([
                'success' => false,
                'message' => "Commande minimum : {$partner->min_order} FCFA",
            ], 422);
        }

        $deliveryFee = 500; // Frais fixes pour le MVP

        // Créer la commande
        $order = Order::create([
            'client_id'        => $client->id,
            'partner_id'       => $partner->id,
            'status'           => 'pending',
            'total_amount'     => $total + $deliveryFee,
            'delivery_fee'     => $deliveryFee,
            'delivery_address' => $request->delivery_address,
            'delivery_lat'     => $request->delivery_lat,
            'delivery_lng'     => $request->delivery_lng,
            'notes'            => $request->notes,
            'idempotency_key'  => $request->idempotency_key,
        ]);

        // Créer les articles
        foreach ($items as $item) {
            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $item['product']->id,
                'quantity'   => $item['quantity'],
                'unit_price' => $item['product']->price,
            ]);
        }

        // Notifier le partenaire
        $this->orderService->notifyPartner($order);

        return response()->json([
            'success' => true,
            'message' => 'Commande créée avec succès',
            'data'    => $order->load(['partner', 'items.product']),
        ], 201);
    }

    /**
     * Détail d'une commande
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $client = $request->user()->client;

        // Code nettoyé et unifié pour charger proprement les relations
        $order = Order::with([
            'partner',
            'items.product',
            'delivery_agent.user',
            'payment',
        ])
        ->where('client_id', $client->id)
        ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * Annuler une commande
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $client = $request->user()->client;

        $order = Order::where('client_id', $client->id)->findOrFail($id);

        // Ne peut annuler que si en attente ou confirmée
        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'annuler une commande en cours de livraison',
            ], 422);
        }

        $order->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Commande annulée',
        ]);
    }
}
