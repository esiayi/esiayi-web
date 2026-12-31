<?php

namespace App\Filament\Resources\DetailerBusinesses\Schemas;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Resources\DetailerBusinesses\Tables\DetailerBusinessesTable;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DetailerBusinessInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Business')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (BusinessStatus $state) => $state->label())
                            ->color(fn (BusinessStatus $state) => DetailerBusinessesTable::statusColor($state)),
                        TextEntry::make('status_reason')
                            ->label('Reason')
                            ->visible(fn (DetailerBusiness $record) => filled($record->status_reason))
                            ->columnSpanFull(),
                        TextEntry::make('service_mode')
                            ->label('Works')
                            ->formatStateUsing(fn (ServiceMode $state) => $state->label()),
                        TextEntry::make('base_postcode')
                            ->label('Base postcode'),
                        TextEntry::make('coverage_miles')
                            ->label('Travels')
                            ->suffix(' miles')
                            ->placeholder('Not set'),
                        TextEntry::make('unit_address')
                            ->label('Unit')
                            ->visible(fn (DetailerBusiness $record) => $record->service_mode->coversUnit()),
                        TextEntry::make('rating')->label('Rating')->state(fn (DetailerBusiness $record) => ($count = $record->reviews()->visible()->count())
                            ? number_format($record->reviews()->visible()->avg('rating'), 1)." from {$count}"
                            : 'No reviews yet'),
                        TextEntry::make('detailer_cancellations')->label('Jobs they cancelled')->state(fn (DetailerBusiness $record) => $record->bookings()
                            ->whereHas('events', fn ($q) => $q->where('to_status', BookingStatus::CancelledByDetailer))->count()),
                        TextEntry::make('phone')
                            ->placeholder('Not given'),
                        TextEntry::make('about')
                            ->placeholder('Not written yet')
                            ->columnSpanFull(),
                    ]),
                Section::make('Setup')
                    ->schema([
                        TextEntry::make('checklist')
                            ->hiddenLabel()
                            ->state(fn (DetailerBusiness $record) => collect($record->readiness()->checks)
                                ->map(fn ($c) => ($c['done'] ? 'Done: ' : 'Missing: ').$c['label'])
                                ->all())
                            ->listWithLineBreaks()
                            ->bulleted(),
                    ]),
                Section::make('Documents')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('documents')
                            ->hiddenLabel()
                            ->placeholder('No documents uploaded yet.')
                            ->columns(5)
                            ->schema([
                                TextEntry::make('type')
                                    ->formatStateUsing(fn (DocumentType $state) => $state->label()),
                                TextEntry::make('covers_customer_vehicles')
                                    ->label('Covers customers\' cars')
                                    ->state(fn (BusinessDocument $record) => $record->type === DocumentType::PublicLiabilityInsurance ? ($record->covers_customer_vehicles ? 'Detailer says yes: check the policy' : 'Not confirmed') : 'n/a')
                                    ->color(fn (BusinessDocument $record) => $record->type === DocumentType::PublicLiabilityInsurance && ! $record->covers_customer_vehicles ? 'danger' : null),
                                TextEntry::make('original_name')
                                    ->label('File')
                                    ->url(fn (BusinessDocument $record) => $record->temporaryUrl(), shouldOpenInNewTab: true)
                                    ->color('primary'),
                                TextEntry::make('expires_at')
                                    ->label('Expires')
                                    ->date('j M Y')
                                    ->placeholder('No expiry')
                                    ->color(fn (BusinessDocument $record) => $record->isCurrent() ? null : 'danger'),
                                TextEntry::make('created_at')
                                    ->label('Uploaded')
                                    ->date('j M Y'),
                            ]),
                    ]),
                Section::make('Compliance')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('no_run_off_confirmed_at')
                            ->label('No run-off on mobile jobs')
                            ->state(fn (DetailerBusiness $record) => $record->service_mode->coversMobile() ? ($record->no_run_off_confirmed_at ? 'Confirmed '.$record->no_run_off_confirmed_at->format('j M Y') : 'Not confirmed') : 'Unit only'),
                        TextEntry::make('legal_type')
                            ->label('Trades as')
                            ->formatStateUsing(fn (?string $state) => match ($state) {
                                'company' => 'Limited company or LLP', 'sole_trader' => 'Sole trader', default => 'Not given'
                            })
                            ->placeholder('Not given'),
                        TextEntry::make('tax_details')
                            ->label('HMRC reporting details')
                            ->state(fn (DetailerBusiness $record) => ($missing = $record->missingTaxDetails()) ? 'Missing: '.implode(', ', $missing) : 'Complete')
                            ->color(fn (DetailerBusiness $record) => $record->missingTaxDetails() ? 'warning' : 'success'),
                    ]),
                Section::make('People')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('members')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('email'),
                                TextEntry::make('pivot.role')
                                    ->label('Role')
                                    ->formatStateUsing(fn ($state) => ucfirst($state->value ?? $state)),
                            ]),
                    ]),
            ]);
    }
}
