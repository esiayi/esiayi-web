<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingItemKind;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Filament\Partner\Pages\Payouts;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use App\Filament\Partner\Resources\BusinessDocuments\BusinessDocumentResource;
use App\Support\Format;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/** The top of the detailer's day: a greeting, anything blocking work, and the next job with its next step. */
class TodayHero extends Widget
{
    protected static ?int $sort = -3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected string $view = 'filament.partner.widgets.today-hero';

    protected function getViewData(): array
    {
        /** @var DetailerBusiness $business */
        $business = Filament::getTenant();
        $tz = config('app.display_timezone');
        $now = now($tz);
        $live = [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut];

        $today = $business->bookings()->whereIn('status', $live)->whereBetween('starts_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()]);
        $readiness = $business->readiness();

        $next = $business->bookings()
            ->with(['customer', 'service.parent', 'station', 'items', 'topUps'])
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress])
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->first();

        return [
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning',
                $now->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'name' => str(auth()->user()?->name)->before(' ')->toString(),
            'date' => $now->format('l j F'),
            'jobsToday' => (clone $today)->count(),
            'earnToday' => Format::money((int) (clone $today)->sum('detailer_share_pence')),
            'ready' => $readiness->isComplete(),
            'stepsDone' => collect($readiness->checks)->where('done', true)->count(),
            'stepsTotal' => count($readiness->checks),
            'banners' => $this->banners($business),
            'next' => $next ? $this->describe($next) : null,
        ];
    }

    /** @return list<array{tone: string, text: string, action: string, url: string}> */
    private function banners(DetailerBusiness $business): array
    {
        $banners = [];
        $insurance = $business->documents()
            ->where('type', DocumentType::PublicLiabilityInsurance)
            ->whereNotNull('expires_at')
            ->orderByDesc('expires_at')
            ->first();

        if ($insurance && $insurance->expires_at->lte(now()->addDays(14))) {
            $banners[] = [
                'tone' => $insurance->isCurrent() ? 'amber' : 'rose',
                'text' => $insurance->isCurrent()
                    ? 'Your insurance certificate runs out on '.$insurance->expires_at->format('j F').'. Upload the new one so customers can keep booking you.'
                    : 'Your insurance certificate has run out. Customers can\'t book you until you upload a current one.',
                'action' => 'Upload certificate',
                'url' => BusinessDocumentResource::getUrl(),
            ];
        }

        if ($business->stripe_account_id && ! $business->payouts_enabled) {
            $banners[] = ['tone' => 'amber', 'text' => 'Stripe needs more details before it can pay you.', 'action' => 'Finish payouts', 'url' => Payouts::getUrl()];
        }

        $disputed = $business->bookings()->where('status', BookingStatus::Disputed)->count();
        if ($disputed) {
            $banners[] = ['tone' => 'amber', 'text' => $disputed.' '.str('job')->plural($disputed).' with a problem reported. The payout waits until ESIAYI decides.', 'action' => 'See jobs', 'url' => BookingResource::getUrl('index', ['tab' => 'attention'])];
        }

        return $banners;
    }

    /** @return array<string, mixed> */
    private function describe(Booking $booking): array
    {
        $tz = config('app.display_timezone');
        $start = Format::local($booking->starts_at);
        $now = now($tz);
        $mobile = $booking->mode === ServiceMode::Mobile;
        $address = collect([$booking->address_line_1, $booking->town, $booking->postcode])->filter()->join(', ');
        $waiting = $booking->pendingTopUp() !== null;

        $minutes = (int) round($now->diffInMinutes($start, false));
        $when = match (true) {
            $booking->status === BookingStatus::InProgress => 'In progress',
            $minutes < 0 => 'Running '.abs($minutes).' min late',
            $minutes < 60 => "In {$minutes} min",
            $start->isSameDay($now) => 'In '.intdiv($minutes, 60).' h '.($minutes % 60).' min',
            $start->isSameDay($now->copy()->addDay()) => 'Tomorrow',
            default => $start->format('l j M'),
        };

        [$action, $hint] = match (true) {
            $waiting => ['Open job', 'Waiting for the customer to pay for the bigger car.'],
            $booking->status === BookingStatus::InProgress => ['Finish job', 'Add after photos and a note for the customer.'],
            $mobile && ! $booking->on_the_way_at => ["I'm on my way", 'We\'ll tell the customer you\'re coming.'],
            default => ['Start job', 'Take before photos to start.'],
        };

        $level = $booking->service?->parent ? $booking->service->levelLabel() : null;

        return [
            'url' => BookingResource::getUrl('view', ['record' => $booking]),
            'when' => $when,
            'late' => $minutes < 0 && $booking->status === BookingStatus::Confirmed,
            'status' => $booking->status,
            'start' => $start->format('H:i'),
            'end' => Format::local($booking->ends_at)->format('H:i'),
            'day' => $start->isSameDay($now) ? 'Today' : $start->format('D j M'),
            'customer' => str($booking->customer?->name)->before(' ')->toString(),
            'phone' => $booking->customer?->phone,
            'plate' => $booking->vehicle_registration,
            'car' => collect([$booking->vehicle_description, $booking->size_class->label()])->filter()->join(' · '),
            'service' => $booking->service?->parent?->name ?? $booking->service?->name ?? 'Removed service',
            'level' => $level,
            'addOns' => $booking->items->where('kind', BookingItemKind::AddOn)->pluck('name')->all(),
            'mobile' => $mobile,
            'place' => $mobile ? $address : ($booking->station?->name ?? 'At your unit'),
            'directions' => $mobile ? 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($address) : null,
            'waze' => $mobile ? 'https://waze.com/ul?q='.urlencode($address).'&navigate=yes' : null,
            'youGet' => Format::money($booking->detailer_share_pence),
            'action' => $action,
            'hint' => $hint,
        ];
    }
}
