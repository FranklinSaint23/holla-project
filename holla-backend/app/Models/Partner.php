<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'business_name', 'business_type',
        'address', 'latitude', 'longitude', 'opening_hours',
        'image', 'is_verified', 'is_open', 'rating',
        'reviews_count', 'delivery_time', 'min_order',
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'is_verified'   => 'boolean',
        'is_open'       => 'boolean',
        'latitude'      => 'float',
        'longitude'     => 'float',
        'rating'        => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Calcule la distance depuis un point en km (formule Haversine)
    public function distanceFrom(float $lat, float $lng): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($this->latitude - $lat);
        $dLng = deg2rad($this->longitude - $lng);
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat)) * cos(deg2rad($this->latitude)) *
             sin($dLng/2) * sin($dLng/2);
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1-$a));
    }
}
