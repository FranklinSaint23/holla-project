<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id', 'partner_id', 'delivery_agent_id',
        'status', 'total_amount', 'delivery_fee',
        'delivery_address', 'delivery_lat', 'delivery_lng',
        'notes', 'estimated_delivery_time', 'idempotency_key',
    ];

    protected $casts = [
        'total_amount'            => 'integer',
        'delivery_fee'            => 'integer',
        'delivery_lat'            => 'float',
        'delivery_lng'            => 'float',
        'estimated_delivery_time' => 'integer',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function delivery_agent(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgent::class, 'delivery_agent_id');
    }
    
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}

