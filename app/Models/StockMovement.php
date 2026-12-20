<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    protected $fillable = [
        'store_id',
        'product_variant_id',
        'user_id',
        'movement_type',
        'quantity_before',
        'quantity_change',
        'quantity_after',
        'reference_type',
        'reference_id',
        'notes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function movementTypeLabel(): string
    {
        $type = StockMovementType::tryFrom((string) $this->movement_type);

        return $type?->label() ?? ucfirst(str_replace('_', ' ', (string) $this->movement_type));
    }

    public function movementTypeBadge(): string
    {
        $type = StockMovementType::tryFrom((string) $this->movement_type);

        return $type?->badgeVariant() ?? 'neutral';
    }

    public function referenceNumber(): ?string
    {
        $reference = $this->reference;

        if ($reference === null) {
            return null;
        }

        return $reference->reference_number ?? null;
    }

    public function referenceRoute(): ?string
    {
        if (! $this->reference_id) {
            return null;
        }

        return match ($this->reference_type) {
            StockReceiving::class => route('stock-receiving.show', $this->reference_id),
            StockDistribution::class => route('stock-distribution.show', $this->reference_id),
            StockOpname::class => route('stock-opname.show', $this->reference_id),
            StockAdjustment::class => route('stock-adjustment.show', $this->reference_id),
            default => null,
        };
    }
}
