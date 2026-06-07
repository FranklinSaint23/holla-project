<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    /**
     * Liste des partenaires avec filtres et tri par distance
     */
    public function index(Request $request): JsonResponse
    {
        $query = Partner::with('user')
            ->where('is_verified', true);

        // Filtre par type/catégorie
        if ($request->business_type) {
            $query->where('business_type', $request->business_type);
        }

        // Filtre ouvert maintenant
        if ($request->is_open) {
            $query->where('is_open', true);
        }

        // Recherche par nom
        if ($request->search) {
            $query->where('business_name', 'ilike', "%{$request->search}%");
        }

        $partners = $query->get();

        // Calculer et trier par distance si coordonnées fournies
        if ($request->lat && $request->lng) {
            $lat = (float) $request->lat;
            $lng = (float) $request->lng;

            $partners = $partners->map(function ($partner) use ($lat, $lng) {
                $partner->distance = $partner->distanceFrom($lat, $lng);
                return $partner;
            })->sortBy('distance')->values();

            // Filtrer dans un rayon de 20km
            $partners = $partners->filter(fn($p) => $p->distance <= 20)->values();
        }

        return response()->json([
            'success' => true,
            'data'    => $partners->take($request->limit ?? 20),
        ]);
    }

    /**
     * Détail d'un partenaire
     */
    public function show(int $id): JsonResponse
    {
        $partner = Partner::with(['user', 'products' => function ($q) {
            $q->where('is_available', true)->orderBy('category');
        }])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $partner,
        ]);
    }

    /**
     * Produits d'un partenaire
     */
    public function products(Request $request, int $id): JsonResponse
    {
        $partner = Partner::findOrFail($id);

        $products = $partner->products()
            ->where('is_available', true)
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }
}
