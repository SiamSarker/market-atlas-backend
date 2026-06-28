<?php

namespace App\Sync;

enum Metric: string
{
    case Quote = 'quote';
    case CashDebt = 'cash_debt';
    case Performance = 'performance';
    case Rvol = 'rvol';

    /** The per-feed cursor column on the companies table. */
    public function cursorColumn(): string
    {
        return match ($this) {
            self::Quote => 'synced_quote_at',
            self::CashDebt => 'synced_cash_debt_at',
            self::Performance => 'synced_performance_at',
            self::Rvol => 'synced_rvol_at',
        };
    }
}
