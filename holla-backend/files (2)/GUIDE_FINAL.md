# HOLLA Backend — Guide de démarrage complet

## Structure finale du projet
```
holla-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/AuthController.php
│   │   │   ├── Client/
│   │   │   │   ├── OrderController.php
│   │   │   │   ├── PartnerController.php
│   │   │   │   ├── PaymentController.php
│   │   │   │   └── ServiceRequestController.php
│   │   │   ├── Partner/PartnerDashboardController.php
│   │   │   ├── Delivery/DeliveryController.php
│   │   │   └── Admin/AdminController.php
│   │   ├── Middleware/RoleMiddleware.php
│   │   └── Requests/
│   │       ├── RegisterRequest.php
│   │       ├── LoginRequest.php
│   │       └── CreateOrderRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Client.php
│   │   ├── Partner.php
│   │   ├── Provider.php
│   │   ├── DeliveryAgent.php
│   │   ├── Product.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   ├── ServiceRequest.php
│   │   └── Payment.php
│   └── Services/
│       ├── OrderService.php
│       ├── PaymentService.php
│       └── NotificationService.php
├── database/
│   ├── migrations/ (12 fichiers)
│   └── seeders/DatabaseSeeder.php
├── routes/api.php
└── config/cors.php
```

---

## ÉTAPES D'INSTALLATION

### 1. Créer le projet
```bash
composer create-project laravel/laravel holla-backend "^10.0"
cd holla-backend
composer require laravel/sanctum
```

### 2. Copier tous les fichiers générés dans le projet

### 3. Enregistrer le middleware dans app/Http/Kernel.php
```php
// Dans le tableau $middlewareAliases
'role' => \App\Http\Middleware\RoleMiddleware::class,
```

### 4. Installer Sanctum
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### 5. Ajouter dans config/services.php
```php
'notchpay' => [
    'public_key'  => env('NOTCHPAY_PUBLIC_KEY'),
    'private_key' => env('NOTCHPAY_PRIVATE_KEY'),
    'hash'        => env('NOTCHPAY_HASH'),
],
```
pk_test.nUn5kODVYT1zQIREh0zp10qGXHATo9xeCgpqdZ0oAqMM0rW6ViLhYKBQvpDDaTihgxgwYOnqIu29W4a8jBdEsdXcPHcXQOhRoMySTqsyuWPxr4lwiBIgrPlZWQh2V

sk_test.8tO8dIjKINml4QODHLvhmP6bnFCfeBYDGkcDL5gnYlaWtO5m7uJ1nhLp5YaZKbTZLZ3A1n8bqlR2YPegvvAu7JaidH1xzeDhWzMQyE9rKNlCLIeBOM42nz3tKzDr8

hsk_test.FTphSN7X1Q91MVIZXIfzgg6f0hEB17RbV36uO6N1emugkuqpPb24vBc073www1wDzAgIJLJglaoNkqPTGVTmMEodCT5qjIwJBORQi89cMwKZq6QoteGGH8HMGlBUU

### 6. Configurer .env
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=holla_db
DB_USERNAME=postgres
DB_PASSWORD=ton_mot_de_passe

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
```

### 7. Créer la base de données PostgreSQL
```bash
# Dans psql
CREATE DATABASE holla_db;
```

### 8. Lancer les migrations et le seeder
```bash
php artisan key:generate
php artisan migrate
php artisan db:seed
```

### 9. Lancer le serveur
```bash
php artisan serve
# Disponible sur http://127.0.0.1:8000
```

---

## TESTER L'API IMMÉDIATEMENT

### Test 1 — Health check
```bash
curl http://127.0.0.1:8000/api/v1/health
```
Réponse attendue :
```json
{"status":"healthy","database":"ok","version":"1.0.0"}
```

### Test 2 — Inscription
```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Franklin Test",
    "email": "test@holla.cm",
    "phone": "677123456",
    "password": "password123",
    "role": "client"
  }'
```

### Test 3 — Connexion
```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"client@holla.cm","password":"password"}'
```
Récupère le token dans la réponse.

### Test 4 — Liste partenaires (avec token)
```bash
curl http://127.0.0.1:8000/api/v1/client/partners \
  -H "Authorization: Bearer DeW07MJxFidIUnkNmDIpeNMmCUdi53BKDdSVI7tM92ac29f8"
```

### Test 5 — Passer une commande
```bash
curl -X POST http://127.0.0.1:8000/api/v1/client/orders \
  -H "Authorization: Bearer TON_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "partner_id": 1,
    "items": [{"product_id": 1, "quantity": 2}],
    "delivery_address": "Bastos, Yaoundé",
    "delivery_lat": 3.8667,
    "delivery_lng": 11.5167
  }'
```

---

## CONNECTER LE FRONTEND EXPO

Dans `services/api.service.ts`, remplace l'IP :

```typescript
// Trouver ton IP locale
// Windows : ipconfig → IPv4 Address
// Mac/Linux : ifconfig | grep inet

const API_URL = __DEV__
  ? 'http://192.168.X.X:8000/api/v1'  // ← Ton IP ici
  : 'https://api.holla.cm/api/v1';
```

**Important :** Utilise ton IP locale (192.168.x.x),
PAS localhost ni 127.0.0.1 — Expo Go sur téléphone
ne peut pas atteindre localhost de ton PC.

---

## COMPTES DE TEST (après db:seed)

| Rôle       | Email                              | Mot de passe |
|------------|------------------------------------|--------------|
| Admin      | admin@holla.cm                     | holla2024    |
| Client     | client@holla.cm                    | password     |
| Restaurant | saveur@holla.cm                    | password     |
| Pharmacie  | pharma@holla.cm                    | password     |
| Livreur    | jean-baptiste.mballa@holla.cm      | password     |
| Plombier   | pierre.mvondo@holla.cm             | password     |

---

## PROBLÈMES FRÉQUENTS ET SOLUTIONS

**Erreur "Connection refused" depuis Expo**
→ Utilise l'IP locale, pas localhost

**Erreur 419 CSRF**
→ Ajouter dans config/cors.php : 'paths' => ['api/*']

**Erreur "role middleware not found"**
→ Vérifier que RoleMiddleware est dans $middlewareAliases du Kernel.php

**Erreur PostgreSQL "could not connect"**
→ Vérifier que PostgreSQL tourne : `pg_ctl status`
→ Vérifier les credentials dans .env

**Erreur "Class not found"**
→ Lancer : `composer dump-autoload`
