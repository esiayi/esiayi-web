<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Payments\Models\Payout;
use App\Filament\Partner\Pages\Payouts;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/** This week's earnings by day, and where the money is: waiting out the problem window, or paid. */
class PartnerStats extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 1];

    protected string $view = 'filament.partner.widgets.earnings';

    public static function canView(): bool
    {
        return Filament::getTenant()?->readiness()->isComplete() ?? false;
    }

    protected function getViewData(): array
    {
        $business = Filament::getTenant();
        $tz = config('app.display_timezone');
        $now = now($tz);
        $live = [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut];
        $weekStart = $now->copy()->startOfWeek();

        $byDay = $business->bookings()
            ->whereIn('status', $live)
            ->whereBetween('starts_at', [$weekStart, $now->copy()->endOfWeek()])
            ->get(['starts_at', 'detailer_share_pence'])
            ->groupBy(fn ($b) => Format::local($b->starts_at)->dayOfWeekIso)
            ->map(fn ($day) => (int) $day->sum('detailer_share_pence'));

        $days = collect(range(1, 7))->map(fn (int $d) => [
            'label' => $weekStart->copy()->addDays($d - 1)->format('D'),
            'pence' => $byDay[$d] ?? 0,
            'today' => $d === $now->dayOfWeekIso,
        ]);

        $held = $business->bookings()->where('status', BookingStatus::Completed)->whereDoesntHave('payout');
        $nextRelease = (clone $held)->min('completed_at');
        $reviews = $business->reviews()->visible();
        $count = (clone $reviews)->count();

        return [
            'week' => Format::money($days->sum('pence')),
            'days' => $days,
            'max' => max(1, $days->max('pence')),
            'held' => Format::money((int) (clone $held)->sum('detailer_share_pence')),
            'releases' => $nextRelease ? Format::local(CarbonImmutable::parse($nextRelease)->addHours(config('payments.payout_delay_hours')))->format('D j M') : null,
            'paidMonth' => Format::money((int) Payout::where('detailer_business_id', $business->id)->where('created_at', '>=', $now->copy()->startOfMonth())->sum('amount_pence')),
            'rating' => $count ? number_format((clone $reviews)->avg('rating'), 1) : null,
            'reviews' => $count,
            'payoutsUrl' => Payouts::getUrl(),
        ];
    }
}
