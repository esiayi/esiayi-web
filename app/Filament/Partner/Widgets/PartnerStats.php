<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Payments\Models\Payout;
use App\Support\Format;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PartnerStats extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return Filament::getTenant()?->readiness()->isComplete() ?? false;
    }

    protected function getStats(): array
    {
        $business = Filament::getTenant();
        $tz = config('app.display_timezone');
        $live = [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut];

        $today = $business->bookings()->whereIn('status', $live)->whereBetween('starts_at', [now($tz)->startOfDay(), now($tz)->endOfDay()])->count();
        $week = (int) $business->bookings()->whereIn('status', $live)->whereBetween('starts_at', [now($tz)->startOfWeek(), now($tz)->endOfWeek()])->sum('detailer_share_pence');
        $paidOut = (int) Payout::where('detailer_business_id', $business->id)->where('created_at', '>=', now($tz)->startOfMonth())->sum('amount_pence');
        $reviews = $business->reviews()->visible();
        $count = (clone $reviews)->count();

        return [
            Stat::make('Jobs today', $today)->icon(Heroicon::OutlinedCalendarDays),
            Stat::make('Earnings this week', Format::money($week))->icon(Heroicon::OutlinedBanknotes)->description('Your share of this week\'s jobs'),
            Stat::make('Paid out this month', Format::money($paidOut))->icon(Heroicon::OutlinedArrowTrendingUp),
            Stat::make('Rating', $count ? number_format((clone $reviews)->avg('rating'), 1).' ★' : 'No reviews yet')->icon(Heroicon::OutlinedStar)->description($count ? "{$count} ".str('review')->plural($count) : 'Reviews come after finished jobs'),
        ];
    }
}
