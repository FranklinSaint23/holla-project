<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DeliveryAgent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ─── ADMIN ────────────────────────────────────────────
        $admin = User::create([
            'name'     => 'Franklin NJIEPI',
            'email'    => 'admin@holla.cm',
            'phone'    => '677000001',
            'password' => Hash::make('holla2024'),
            'role'     => 'admin',
        ]);

        // ─── CLIENT TEST ──────────────────────────────────────
        $clientUser = User::create([
            'name'     => 'Jean Kamdem',
            'email'    => 'client@holla.cm',
            'phone'    => '677000002',
            'password' => Hash::make('password'),
            'role'     => 'client',
        ]);
        $client = Client::create([
            'user_id'      => $clientUser->id,
            'main_address' => 'Bastos, Yaoundé',
            'latitude'     => 3.8667,
            'longitude'    => 11.5167,
        ]);

        // ─── PARTENAIRES ──────────────────────────────────────
        $partners = [
            [
                'user' => [
                    'name' => 'Restaurant La Saveur', 'email' => 'saveur@holla.cm',
                    'phone' => '677000010', 'role' => 'partner',
                ],
                'partner' => [
                    'business_name' => 'La Saveur du Pays',
                    'business_type' => 'restaurant',
                    'address'       => 'Bastos, Yaoundé',
                    'latitude'      => 3.8650, 'longitude' => 11.5150,
                    'is_verified'   => true, 'is_open' => true,
                    'rating'        => 4.7, 'reviews_count' => 89,
                    'delivery_time' => 30, 'min_order' => 2000,
                ],
                'products' => [
                    ['name' => 'Ndolé complet',     'price' => 3500, 'category' => 'Plats'],
                    ['name' => 'Poulet DG',          'price' => 4500, 'category' => 'Plats'],
                    ['name' => 'Eru and waterfufu',  'price' => 3000, 'category' => 'Plats'],
                    ['name' => 'Jus de gingembre',  'price' => 500,  'category' => 'Boissons'],
                    ['name' => 'Bière 33cl',         'price' => 800,  'category' => 'Boissons'],
                ],
            ],
            [
                'user' => [
                    'name' => 'Pharmacie du Centre', 'email' => 'pharma@holla.cm',
                    'phone' => '677000011', 'role' => 'partner',
                ],
                'partner' => [
                    'business_name' => 'Pharmacie Centrale',
                    'business_type' => 'pharmacy',
                    'address'       => 'Centre-ville, Yaoundé',
                    'latitude'      => 3.8700, 'longitude' => 11.5200,
                    'is_verified'   => true, 'is_open' => true,
                    'rating'        => 4.9, 'reviews_count' => 124,
                    'delivery_time' => 20, 'min_order' => 1000,
                ],
                'products' => [
                    ['name' => 'Paracétamol 500mg (x10)', 'price' => 500,  'category' => 'Médicaments'],
                    ['name' => 'Ibuprofène 400mg (x10)',  'price' => 800,  'category' => 'Médicaments'],
                    ['name' => 'Masques chirurgicaux (x10)', 'price' => 500, 'category' => 'Protection'],
                    ['name' => 'Gel hydroalcoolique',     'price' => 1200, 'category' => 'Hygiène'],
                ],
            ],
            [
                'user' => [
                    'name' => 'Super Épicerie', 'email' => 'epicerie@holla.cm',
                    'phone' => '677000012', 'role' => 'partner',
                ],
                'partner' => [
                    'business_name' => 'Super Épicerie Nlongkak',
                    'business_type' => 'shop',
                    'address'       => 'Nlongkak, Yaoundé',
                    'latitude'      => 3.8600, 'longitude' => 11.5100,
                    'is_verified'   => true, 'is_open' => true,
                    'rating'        => 4.5, 'reviews_count' => 67,
                    'delivery_time' => 25, 'min_order' => 1500,
                ],
                'products' => [
                    ['name' => 'Riz parfumé 5kg',   'price' => 4500, 'category' => 'Alimentation'],
                    ['name' => 'Huile palme 1L',     'price' => 1500, 'category' => 'Alimentation'],
                    ['name' => 'Sucre 1kg',          'price' => 800,  'category' => 'Alimentation'],
                    ['name' => 'Eau minérale 1.5L',  'price' => 300,  'category' => 'Boissons'],
                    ['name' => 'Sardines (boîte)',   'price' => 600,  'category' => 'Conserves'],
                ],
            ],
        ];

        foreach ($partners as $p) {
            $partnerUser = User::create([...$p['user'], 'password' => Hash::make('password')]);
            $partner     = Partner::create([...$p['partner'], 'user_id' => $partnerUser->id]);
            foreach ($p['products'] as $product) {
                Product::create([...$product, 'partner_id' => $partner->id, 'is_available' => true]);
            }
        }

        // ─── PRESTATAIRES ─────────────────────────────────────
        $providerData = [
            ['skill' => 'plumbing',     'name' => 'Pierre Mvondo',   'phone' => '677000020', 'years' => 8,  'zone' => 'Yaoundé Centre', 'rating' => 4.8],
            ['skill' => 'electricity',  'name' => 'Alain Biya',      'phone' => '677000021', 'years' => 12, 'zone' => 'Bastos, Nlongkak', 'rating' => 4.9],
            ['skill' => 'cleaning',     'name' => 'Marie Essomba',   'phone' => '677000022', 'years' => 5,  'zone' => 'Tout Yaoundé', 'rating' => 4.7],
            ['skill' => 'it',           'name' => 'Kevin Lekane',    'phone' => '677000023', 'years' => 6,  'zone' => 'Yaoundé', 'rating' => 4.6],
            ['skill' => 'painting',     'name' => 'Serge Mballa',    'phone' => '677000024', 'years' => 10, 'zone' => 'Centre et Sud', 'rating' => 4.5],
        ];

        foreach ($providerData as $pd) {
            $providerUser = User::create([
                'name' => $pd['name'], 'email' => strtolower(str_replace(' ', '.', $pd['name'])) . '@holla.cm',
                'phone' => $pd['phone'], 'password' => Hash::make('password'), 'role' => 'provider',
            ]);
            Provider::create([
                'user_id'           => $providerUser->id,
                'skill'             => $pd['skill'],
                'is_available'      => true,
                'intervention_zone' => $pd['zone'],
                'rating'            => $pd['rating'],
                'reviews_count'     => rand(20, 150),
                'years_experience'  => $pd['years'],
                'latitude'          => 3.8480 + (rand(-100, 100) / 10000),
                'longitude'         => 11.5021 + (rand(-100, 100) / 10000),
            ]);
        }

        // ─── LIVREURS ─────────────────────────────────────────
        $deliveryData = [
            ['name' => 'Jean-Baptiste Mballa', 'phone' => '677000030', 'vehicle' => 'moto', 'rating' => 4.8],
            ['name' => 'Simon Atangana',       'phone' => '677000031', 'vehicle' => 'moto', 'rating' => 4.7],
            ['name' => 'Paul Nkodo',           'phone' => '677000032', 'vehicle' => 'bicycle', 'rating' => 4.6],
        ];

        foreach ($deliveryData as $dd) {
            $deliveryUser = User::create([
                'name' => $dd['name'], 'email' => strtolower(str_replace(' ', '.', $dd['name'])) . '@holla.cm',
                'phone' => $dd['phone'], 'password' => Hash::make('password'), 'role' => 'delivery',
            ]);
            DeliveryAgent::create([
                'user_id'      => $deliveryUser->id,
                'vehicle_type' => $dd['vehicle'],
                'is_available' => true,
                'rating'       => $dd['rating'],
                'latitude'     => 3.8480 + (rand(-200, 200) / 10000),
                'longitude'    => 11.5021 + (rand(-200, 200) / 10000),
            ]);
        }

        // ─── COMMANDE DE TEST ─────────────────────────────────
        $firstPartner = Partner::first();
        $firstProduct = Product::where('partner_id', $firstPartner->id)->first();

        $order = Order::create([
            'client_id'        => $client->id,
            'partner_id'       => $firstPartner->id,
            'status'           => 'delivered',
            'total_amount'     => $firstProduct->price + 500,
            'delivery_fee'     => 500,
            'delivery_address' => 'Bastos, Yaoundé',
            'delivery_lat'     => 3.8667,
            'delivery_lng'     => 11.5167,
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $firstProduct->id,
            'quantity'   => 1,
            'unit_price' => $firstProduct->price,
        ]);

        $this->command->info('✅ Base HOLLA initialisée avec succès !');
        $this->command->info('');
        $this->command->info('Comptes de test :');
        $this->command->info('  Admin    : admin@holla.cm / holla2024');
        $this->command->info('  Client   : client@holla.cm / password');
        $this->command->info('  Partenaire : saveur@holla.cm / password');
        $this->command->info('  Livreur  : jean-baptiste.mballa@holla.cm / password');
    }
}
