<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_users'     => User::count(),
                'total_clients'   => User::where('role', 'client')->count(),
                'total_partners'  => User::where('role', 'partner')->count(),
                'total_deliveries'=> User::where('role', 'delivery')->count(),
                'orders_today'    => Order::whereDate('created_at', today())->count(),
                'revenue_today'   => Payment::whereDate('created_at', today())->where('status', 'success')->sum('amount'),
                'pending_orders'  => Order::where('status', 'pending')->count(),
                'active_deliveries'=> Order::where('status', 'in_delivery')->count(),
            ],
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::when($request->role, fn($q) => $q->where('role', $request->role))
            ->when($request->search, fn($q) => $q->where('name', 'ilike', "%{$request->search}%")
                ->orWhere('email', 'ilike', "%{$request->search}%"))
            ->latest()
            ->paginate(30);

        return response()->json([
            'success' => true,
            'data'    => $users->items(),
            'meta'    => ['page' => $users->currentPage(), 'total' => $users->total()],
        ]);
    }

    public function showUser(int $id): JsonResponse
    {
        $user = User::with(['client', 'partner', 'provider', 'deliveryAgent'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $user]);
    }

    public function suspendUser(int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        if ($user->role === 'admin') {
            return response()->json(['success' => false, 'message' => 'Impossible de suspendre un admin'], 403);
        }
        $user->update(['is_active' => false]);
        return response()->json(['success' => true, 'message' => 'Utilisateur suspendu']);
    }

    public function activateUser(int $id): JsonResponse
    {
        User::findOrFail($id)->update(['is_active' => true]);
        return response()->json(['success' => true, 'message' => 'Utilisateur activé']);
    }

    public function orders(Request $request): JsonResponse
    {
        $orders = Order::with(['client.user', 'partner', 'deliveryAgent.user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(30);
        return response()->json(['success' => true, 'data' => $orders->items()]);
    }

    public function payments(Request $request): JsonResponse
    {
        $payments = Payment::with(['order.client.user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(30);
        return response()->json(['success' => true, 'data' => $payments->items()]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $last30 = now()->subDays(30);

        $dailyOrders = Order::where('created_at', '>=', $last30)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as gmv')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $revenueByMethod = Payment::where('status', 'success')
            ->where('created_at', '>=', $last30)
            ->selectRaw('method, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('method')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'daily_orders'       => $dailyOrders,
                'revenue_by_method'  => $revenueByMethod,
                'total_gmv'          => $dailyOrders->sum('gmv'),
                'total_orders'       => $dailyOrders->sum('orders'),
                'holla_revenue'      => Payment::where('status', 'success')->where('created_at', '>=', $last30)->sum('amount') * 0.08,
            ],
        ]);
    }
}
