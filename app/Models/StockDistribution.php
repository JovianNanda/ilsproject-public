<?php

namespace App\Models;

use App\Enums\StockDistributionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class StockDistribution extends Model
{
    protected $fillable = [
        'reference_number',
        'source_store_id',
        'destination_store_id',
        'created_by',
        'confirmed_by',
        'status',
        'sent_at',
        'received_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StockDistributionStatus::class,
            'sent_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function sourceStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'source_store_id');
    }

    public function destinationStore(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'destination_store_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockDistributionItem::class);
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    public function isInTransit(): bool
    {
        return $this->status === StockDistributionStatus::InTransit;
    }

    public function isReceived(): bool
    {
        return $this->status === StockDistributionStatus::Received;
    }

    public function isCancelled(): bool
    {
        return $this->status === StockDistributionStatus::Cancelled;
    }
}
