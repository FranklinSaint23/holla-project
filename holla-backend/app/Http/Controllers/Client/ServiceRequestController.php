<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceRequestController extends Controller
{
    /**
     * Mes demandes de service
     */
    public function index(Request $request): JsonResponse
    {
        $client = $request->user()->client;

        $requests = ServiceRequest::with(['provider.user'])
            ->where('client_id', $client->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $requests->items(),
        ]);
    }

    /**
     * Créer une demande de service
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'skill_needed'  => 'required|string',
            'description'   => 'required|string|min:10|max:1000',
            'address'       => 'required|string',
            'landmark'      => 'nullable|string',
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
            'scheduled_at'  => 'nullable|date|after:now',
        ]);

        $client = $request->user()->client;

        $serviceRequest = ServiceRequest::create([
            'client_id'    => $client->id,
            'skill_needed' => $request->skill_needed,
            'description'  => $request->description,
            'address'      => $request->address,
            'landmark'     => $request->landmark,
            'latitude'     => $request->latitude,
            'longitude'    => $request->longitude,
            'scheduled_at' => $request->scheduled_at,
            'status'       => 'pending',
        ]);

        // Notifier les prestataires disponibles avec la bonne compétence
        $providers = Provider::where('skill', $request->skill_needed)
            ->where('is_available', true)
            ->get();

        // TODO: Notifier via Pusher + Push notification

        return response()->json([
            'success' => true,
            'message' => 'Demande envoyée. Un prestataire vous contactera bientôt.',
            'data'    => $serviceRequest->load('provider.user'),
        ], 201);
    }

    /**
     * Détail d'une demande
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $client = $request->user()->client;

        $serviceRequest = ServiceRequest::with(['provider.user'])
            ->where('client_id', $client->id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $serviceRequest,
        ]);
    }

    /**
     * Liste des prestataires disponibles
     */
    public function providers(Request $request): JsonResponse
    {
        $query = Provider::with('user')
            ->where('is_available', true);

        if ($request->skill) {
            $query->where('skill', $request->skill);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('skill', 'ilike', "%{$request->search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'ilike', "%{$request->search}%"));
            });
        }

        $providers = $query->orderBy('rating', 'desc')->get();

        // Calculer distance si coords fournies
        if ($request->lat && $request->lng) {
            $lat = (float) $request->lat;
            $lng = (float) $request->lng;
            $providers = $providers->map(function ($provider) use ($lat, $lng) {
                if ($provider->latitude && $provider->longitude) {
                    $earthRadius = 6371;
                    $dLat = deg2rad($provider->latitude - $lat);
                    $dLng = deg2rad($provider->longitude - $lng);
                    $a = sin($dLat/2)**2 + cos(deg2rad($lat)) * cos(deg2rad($provider->latitude)) * sin($dLng/2)**2;
                    $provider->distance = round($earthRadius * 2 * atan2(sqrt($a), sqrt(1-$a)), 1);
                }
                return $provider;
            });
        }

        return response()->json([
            'success' => true,
            'data'    => $providers,
        ]);
    }
}
