<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Receiving = 'receiving';
    case DistributionOut = 'distribution_out';
    case DistributionIn = 'distribution_in';
    case DistributionCancel = 'distribution_cancel';
    case Opname = 'opname';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Receiving => 'Stock Receiving',
            self::DistributionOut => 'Distribution Out',
            self::DistributionIn => 'Distribution In',
            self::DistributionCancel => 'Distribution Cancelled',
            self::Opname => 'Stock Opname',
            self::Adjustment => 'Stock Adjustment',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Receiving => 'success',
            self::DistributionOut => 'warning',
            self::DistributionIn => 'info',
            self::DistributionCancel => 'neutral',
            self::Opname => 'accent',
            self::Adjustment => 'neutral',
        };
    }
}
