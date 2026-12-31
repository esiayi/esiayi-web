<?php

namespace App\Filament\Widgets;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\BookingIssue;
use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Payments\Models\Payment;
use App\Support\Format;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class MarketplaceStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $weekAgo = now()->subDays(7);
        $daily = collect(range(13, 0))->map(fn ($d) => Booking::whereNotNull('confirmed_at')->whereBetween('confirmed_at', [now()->subDays($d)->startOfDay(), now()->subDays($d)->endOfDay()])->count());
        $thisWeek = Booking::where('confirmed_at', '>=', $weekAgo)->count();
        $lastWeek = Booking::whereBetween('confirmed_at', [now()->subDays(14), $weekAgo])->count();

        $paid = Payment::where('paid_at', '>=', $weekAgo);
        $takings = (int) (clone $paid)->sum(DB::raw('amount_pence - refunded_pence'));

        // ESIAYI keeps its fee on whatever wasn't refunded, plus the courtesy car hire.
        $earned = (int) Booking::query()
            ->join('payments', 'payments.booking_id', '=', 'bookings.id')
            ->where('payments.paid_at', '>=', $weekAgo)
            ->sum(DB::raw('bookings.fee_pence * (payments.amount_pence - payments.refunded_pence) / payments.amount_pence'))
            + (int) DB::table('booking_items')->join('payments', 'payments.booking_id', '=', 'booking_items.booking_id')
                ->where('payments.paid_at', '>=', $weekAgo)->where('booking_items.kind', 'courtesy_car')->whereColumn('payments.refunded_pence', '<', 'payments.amount_pence')->sum('booking_items.price_pence');

        $owed = (int) Booking::whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed])->sum('detailer_share_pence');

        $attention = BookingIssue::where('status', 'open')->count()
            + DetailerBusiness::where('status', BusinessStatus::Pending)->count()
            + DriverCheck::where('status', DriverCheckStatus::Pending)->count();

        return [
            Stat::make('Bookings in the last 7 days', $thisWeek)->icon(Heroicon::OutlinedCalendarDays)
                ->description($lastWeek ? sprintf('%+d%% on the week before', round(($thisWeek - $lastWeek) / $lastWeek * 100)) : 'First week of bookings')
                ->chart($daily->all())
                ->color($thisWeek >= $lastWeek ? 'success' : 'danger'),
            Stat::make('Takings, 7 days', Format::money($takings))->icon(Heroicon::OutlinedCreditCard)->description('Paid by customers, less refunds'),
            Stat::make('ESIAYI earned, 7 days', Format::money($earned))->icon(Heroicon::OutlinedBanknotes)->description('Fees kept, plus courtesy car hire'),
            Stat::make('Owed to detailers', Format::money($owed))->icon(Heroicon::OutlinedArrowsRightLeft)->description('Booked and done jobs not yet paid out'),
            Stat::make('Detailers live', DetailerBusiness::bookable()->count())->icon(Heroicon::OutlinedBuildingStorefront)->description('Bookable by customers right now'),
            Stat::make('Needs attention', $attention)->icon(Heroicon::OutlinedBellAlert)
                ->description('Problems, detailers and driver checks waiting')
                ->color($attention ? 'warning' : 'gray'),
        ];
    }
}
