<?php

namespace App\Filament\Partner\Pages;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Actions\ConnectPayouts;
use App\Domain\Payments\Models\Payout;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\JobEarnings;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use App\Filament\Support\Ui;
use App\Support\Format;
use App\Support\TaxQuarter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Payouts extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.partner.pages.payouts';

    protected ?string $subheading = 'What each job earns you, and when the money reaches your bank.';

    public const STATEMENT_HEADER = ['Job date', 'Reference', 'Service', 'Registration', 'Job price', 'ESIAYI fee', 'Your part of refunds', 'Bigger car, your share', 'You get', 'Status', 'Paid on', 'Stripe transfer'];

    public function mount(ConnectPayouts $connect, StripeGateway $stripe): void
    {
        $business = $this->business();

        // Back from Stripe's onboarding: check what Stripe now knows instead of waiting for the webhook.
        if (request()->query('stripe') === 'return' && $stripe->isConfigured()) {
            $connect->sync($business);
        }

        // Stripe's link expired before they finished; make a fresh one.
        if (request()->query('stripe') === 'refresh' && $stripe->isConfigured()) {
            $this->redirect($this->onboardingUrl($connect), navigate: false);
        }
    }

    public function business(): DetailerBusiness
    {
        return Filament::getTenant()->refresh();
    }

    public function stripeReady(): bool
    {
        return app(StripeGateway::class)->isConfigured();
    }

    /** Bookings that earn the detailer something, now or later. */
    public static function earningJobs(DetailerBusiness $business): Builder
    {
        return $business->bookings()->getQuery()
            ->with(['payment', 'payout', 'topUps', 'issues', 'business', 'service.parent'])
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut, BookingStatus::Disputed, BookingStatus::CancelledByCustomer])
            ->whereHas('payment', fn (Builder $q) => $q->whereNotNull('paid_at')->whereColumn('refunded_pence', '<', 'amount_pence'));
    }

    /** @return array{held: int, due: int, nextDue: ?string, upcoming: int, paidMonth: int, paidTaxYear: int} */
    public function summary(): array
    {
        $business = $this->business();
        $jobs = self::earningJobs($business)->get()->map(fn (Booking $b) => JobEarnings::for($b));
        $due = $jobs->where('state', JobEarnings::DUE);
        $taxYearStart = TaxQuarter::range(explode('-', TaxQuarter::containing(now()->toImmutable()))[0].'-1')[0];
        $paid = Payout::where('detailer_business_id', $business->id);

        return [
            'held' => (int) $jobs->whereIn('state', [JobEarnings::HELD, JobEarnings::WAITING])->sum('youGet'),
            'due' => (int) $due->sum('youGet'),
            'nextDue' => ($next = $due->pluck('dueAt')->filter()->min()) ? Format::local($next)->format('D j M') : null,
            'upcoming' => (int) $jobs->where('state', JobEarnings::UPCOMING)->sum('youGet'),
            'paidMonth' => (int) (clone $paid)->where('created_at', '>=', now(config('app.display_timezone'))->startOfMonth())->sum(DB::raw('amount_pence - reversed_pence')),
            'paidTaxYear' => (int) (clone $paid)->where('created_at', '>=', $taxYearStart)->sum(DB::raw('amount_pence - reversed_pence')),
        ];
    }

    public function table(Table $table): Table
    {
        $earnings = fn (Booking $record): JobEarnings => JobEarnings::for($record);

        return $table
            ->query(fn () => self::earningJobs(Filament::getTenant()))
            ->defaultSort('starts_at', 'desc')
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('starts_at')->label('Job')->dateTime('D j M')->sortable()
                    ->description(fn (Booking $record) => $record->service?->parent?->name ?? $record->service?->name ?? 'Removed service')
                    ->weight('medium'),
                TextColumn::make('vehicle_registration')->label('Car')->formatStateUsing(fn (?string $state) => Ui::plate($state))->html()->visibleFrom('md'),
                TextColumn::make('job_price')->label('Job price')->state(fn (Booking $record) => Format::money($earnings($record)->jobPrice))->alignEnd(),
                TextColumn::make('fee')->label('ESIAYI fee')->state(fn (Booking $record) => '−'.Format::money($earnings($record)->fee))
                    ->description(fn (Booking $record) => rtrim(rtrim(number_format($record->fee_percent ?? config('payments.fee_percent'), 2), '0'), '.').'%')
                    ->color('gray')->alignEnd(),
                TextColumn::make('adjustments')->label('Refunds and extras')->alignEnd()->visibleFrom('lg')
                    ->state(function (Booking $record) use ($earnings) {
                        $e = $earnings($record);
                        $parts = array_filter([
                            $e->refundPart > 0 ? '−'.Format::money($e->refundPart).' refund' : null,
                            $e->topUpShare > 0 ? '+'.Format::money($e->topUpShare).' bigger car' : null,
                        ]);

                        return $parts ? implode(', ', $parts) : null;
                    })
                    ->placeholder('None'),
                TextColumn::make('you_get')->label('You get')->state(fn (Booking $record) => Format::money($earnings($record)->youGet))
                    ->weight('semibold')->alignEnd(),
                TextColumn::make('payout_state')->label('Status')->badge()
                    ->state(fn (Booking $record) => $earnings($record)->label())
                    ->color(fn (Booking $record) => $earnings($record)->colour())
                    ->description(fn (Booking $record) => self::when($earnings($record))),
            ])
            ->filters([
                SelectFilter::make('quarter')
                    ->label('Tax quarter')
                    ->options(TaxQuarter::recent())
                    ->query(function (Builder $query, array $data) {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }
                        [$from, $to] = TaxQuarter::range($data['value']);

                        return $query->where('starts_at', '>=', $from)->where('starts_at', '<', $to);
                    }),
            ])
            ->emptyStateIcon('heroicon-o-banknotes')
            ->emptyStateHeading('No earnings yet')
            ->emptyStateDescription('Each paid booking shows here with what you get and when it\'s paid.');
    }

    private static function when(JobEarnings $e): ?string
    {
        return match ($e->state) {
            JobEarnings::PAID => $e->paidAt ? Format::local($e->paidAt)->format('j M Y') : null,
            JobEarnings::DUE => $e->dueAt && $e->dueAt->isFuture() ? Format::local($e->dueAt)->format('D j M, H:i') : null,
            JobEarnings::HELD => 'Problem reported',
            JobEarnings::WAITING => 'Connect Stripe',
            default => 'After the job',
        };
    }

    protected function getHeaderActions(): array
    {
        $business = $this->business();

        return [
            Action::make('statement')
                ->label('Download statement')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->modalHeading('Download a statement')
                ->modalDescription('Every job in a UK tax quarter, with ESIAYI\'s fee, refunds and what you were paid. Handy for your bookkeeping.')
                ->modalSubmitActionLabel('Download CSV')
                ->schema([
                    Select::make('quarter')->label('Tax quarter')->options(TaxQuarter::recent())
                        ->default(TaxQuarter::containing(now()->toImmutable()))->required(),
                ])
                ->action(function (array $data): StreamedResponse {
                    $business = $this->business();
                    [$from, $to] = TaxQuarter::range($data['quarter']);
                    $jobs = self::earningJobs($business)->where('starts_at', '>=', $from)->where('starts_at', '<', $to)->orderBy('starts_at')->get();

                    return response()->streamDownload(function () use ($jobs) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, self::STATEMENT_HEADER);
                        foreach ($jobs as $booking) {
                            fputcsv($out, self::statementRow($booking));
                        }
                        fclose($out);
                    }, "esiayi-statement-{$business->slug}-{$data['quarter']}.csv", ['Content-Type' => 'text/csv']);
                }),
            Action::make('connect')
                ->label($business->stripe_account_id ? 'Finish setting up with Stripe' : 'Connect with Stripe')
                ->visible(fn () => $this->stripeReady() && ! $business->payouts_enabled)
                ->action(fn (ConnectPayouts $connect) => $this->redirect($this->onboardingUrl($connect))),
            Action::make('dashboard')
                ->label('Open Stripe')
                ->color('gray')
                ->visible(fn () => $this->stripeReady() && $business->payouts_enabled)
                ->action(fn (ConnectPayouts $connect) => $this->redirect($connect->dashboardUrl($business))),
        ];
    }

    /** @return list<string> */
    public static function statementRow(Booking $booking): array
    {
        $e = JobEarnings::for($booking);
        $pounds = fn (int $pence) => number_format($pence / 100, 2, '.', '');

        return [
            Format::local($booking->starts_at)->format('Y-m-d'),
            $booking->reference,
            $booking->service?->parent?->name ?? $booking->service?->name ?? '',
            $booking->vehicle_registration,
            $pounds($e->jobPrice),
            $pounds($e->fee),
            $pounds($e->refundPart),
            $pounds($e->topUpShare),
            $pounds($e->youGet),
            $e->label(),
            $e->paidAt ? Format::local($e->paidAt)->format('Y-m-d') : '',
            $booking->payout?->stripe_transfer_id ?? '',
        ];
    }

    private function onboardingUrl(ConnectPayouts $connect): string
    {
        return $connect->onboardingUrl(
            $this->business(),
            returnUrl: static::getUrl(['stripe' => 'return']),
            refreshUrl: static::getUrl(['stripe' => 'refresh']),
        );
    }
}
