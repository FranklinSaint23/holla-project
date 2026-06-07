<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Provider extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'skill', 'description', 'certifications',
        'is_available', 'intervention_zone',
        'latitude', 'longitude', 'rating', 'reviews_count', 'years_experience',
    ];

    protected $casts = [
        'certifications' => 'array',
        'is_available'   => 'boolean',
        'latitude'       => 'float',
        'longitude'      => 'float',
        'rating'         => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }
}