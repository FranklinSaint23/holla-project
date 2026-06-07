<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password',
        'role', 'avatar', 'is_active', 'push_token',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
    ];

    // ─── Relations ────────────────────────────────────────────

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function partner(): HasOne
    {
        return $this->hasOne(Partner::class);
    }

    public function provider(): HasOne
    {
        return $this->hasOne(Provider::class);
    }

    public function deliveryAgent(): HasOne
    {
        return $this->hasOne(DeliveryAgent::class);
    }

    // ─── Helpers ──────────────────────────────────────────────

    public function isClient(): bool    { return $this->role === 'client'; }
    public function isPartner(): bool   { return $this->role === 'partner'; }
    public function isProvider(): bool  { return $this->role === 'provider'; }
    public function isDelivery(): bool  { return $this->role === 'delivery'; }
    public function isAdmin(): bool     { return $this->role === 'admin'; }
}
