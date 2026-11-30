<?php

namespace App\Domain\Report;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Report 1: completed sales per day, with totals. */
class SalesSummaryReport extends DateRangeReport
{
    public function title(): string
    {
        return 'Sales Summary Report';
    }

    public function columns(): array
    {
        return [
            'day' => 'Date',
            'transactions' => 'Transactions',
            'units' => 'Units Sold',
            'gross' => 'Gross Sales',
            'discounts' => 'Discounts',
            'vat' => 'VAT',
            'net' => 'Total Collected',
        ];
    }

    private function completedBetween(CarbonInterface $from, CarbonInterface $to)
    {
        return Sale::query()->completed()->whereBetween('completed_at', [$from, $to]);
    }

    protected function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $base = $this->completedBetween($from, $to);
        $count = (clone $base)->count();
        $total = (float) (clone $base)->sum('total');
        $voided = Sale::query()->where('status', SaleStatus::Voided->value)->whereBetween('voided_at', [$from, $to]);

        return [
            'Total Collected' => Money::format($total),
            'Transactions' => (string) $count,
            'Average Sale' => Money::format($count ? $total / $count : 0),
            'Discounts Given' => Money::format((float) (clone $base)->sum('discount_amount')),
            'Voided Sales' => (string) $voided->count() . ' (' . Money::format((float) (clone $voided)->sum('total')) . ')',
        ];
    }

    protected function rows(CarbonInterface $from, CarbonInterface $to): array
    {
        $days = $this->completedBetween($from, $to)
            ->selectRaw('DATE(completed_at) as day, COUNT(*) as transactions, SUM(subtotal) as gross, SUM(discount_amount) as discounts, SUM(tax) as vat, SUM(total) as net')
            ->groupBy('day')->orderBy('day')->get();

        $units = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween('sales.completed_at', [$from, $to])
            ->selectRaw('DATE(sales.completed_at) as day, SUM(sale_items.qty) as units')
            ->groupBy('day')->pluck('units', 'day');

        return $days->map(fn ($d) => [
            'day' => $d->day,
            'transactions' => (int) $d->transactions,
            'units' => (int) ($units[$d->day] ?? 0),
            'gross' => Money::format($d->gross),
            'discounts' => Money::format($d->discounts),
            'vat' => Money::format($d->vat),
            'net' => Money::format($d->net),
        ])->all();
    }
}
