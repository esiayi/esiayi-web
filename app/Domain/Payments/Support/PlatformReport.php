<?php

namespace App\Domain\Payments\Support;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Payments\Enums\LedgerType;
use Illuminate\Support\Facades\DB;

/**
 * The yearly seller figures HMRC's platform reporting rules ask for: who each seller is and what they were paid,
 * with ESIAYI's fees and the number of jobs, per quarter. Rows come from the ledger, so they match Stripe.
 */
final class PlatformReport
{
    public const HEADER = ['Business', 'Trades as', 'Company number', 'Date of birth', 'National Insurance number', 'Address', 'Year', 'Quarter', 'Jobs', 'Paid to seller (£)', 'Taken back after refunds (£)', 'ESIAYI fees (£)'];

    /** @return list<list<string|int>> */
    public static function rows(int $year): array
    {
        $transfer = LedgerType::Transfer->value;
        $reversal = LedgerType::TransferReversal->value;

        $quarters = DB::table('ledger_entries as l')
            ->join('bookings as b', 'b.id', '=', 'l.booking_id')
            ->whereYear('l.occurred_at', $year)
            ->whereIn('l.type', [$transfer, $reversal])
            ->selectRaw('b.detailer_business_id as business_id, extract(quarter from l.occurred_at)::int as quarter,
                count(distinct case when l.type = ? then b.id end) as jobs,
                coalesce(sum(case when l.type = ? then l.amount_pence end), 0) as paid,
                coalesce(sum(case when l.type = ? then l.amount_pence end), 0) as reversed', [$transfer, $transfer, $reversal])
            ->groupBy('business_id', 'quarter')
            ->orderBy('business_id')->orderBy('quarter')
            ->get();

        // One fee per paid-out booking, in the quarter it was paid out.
        $fees = DB::query()
            ->fromSub(DB::table('ledger_entries as l')
                ->join('bookings as b', 'b.id', '=', 'l.booking_id')
                ->whereYear('l.occurred_at', $year)
                ->where('l.type', $transfer)
                ->selectRaw('distinct b.id, b.detailer_business_id as business_id, b.fee_pence, extract(quarter from l.occurred_at)::int as quarter'), 't')
            ->selectRaw('business_id, quarter, sum(fee_pence) as fees')
            ->groupBy('business_id', 'quarter')
            ->get()
            ->keyBy(fn ($r) => "{$r->business_id}-{$r->quarter}");

        $businesses = DetailerBusiness::whereIn('id', $quarters->pluck('business_id')->unique())->get()->keyBy('id');

        return $quarters->map(function ($row) use ($businesses, $fees, $year) {
            $b = $businesses[$row->business_id];

            return [
                $b->name,
                match ($b->legal_type) {
                    'company' => 'Company', 'sole_trader' => 'Sole trader', default => 'Not given'
                },
                (string) $b->company_number,
                $b->owner_date_of_birth?->format('Y-m-d') ?? '',
                (string) $b->owner_ni_number,
                (string) $b->registered_address,
                $year,
                'Q'.$row->quarter,
                (int) $row->jobs,
                number_format($row->paid / 100, 2, '.', ''),
                number_format($row->reversed / 100, 2, '.', ''),
                number_format(($fees["{$row->business_id}-{$row->quarter}"]->fees ?? 0) / 100, 2, '.', ''),
            ];
        })->all();
    }
}
