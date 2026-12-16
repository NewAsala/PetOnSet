<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleAdjustment extends Model
{
    protected $fillable = [
        'sale_id',
        'type',
        'amount',
        'currency',
        'exchange_rate',
        'amount_usd',
        'notes',
        'created_by',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
