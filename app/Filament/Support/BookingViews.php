<?php

namespace App\Filament\Support;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\JobPhoto;
use App\Support\Format;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** The bookings list and detail view, shared by the detailer portal and the admin panel. */
final class BookingViews
{
    public static function table(Table $table, bool $forStaff): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['customer', 'station', 'service', 'business', 'payment', 'payout', 'topUps'])
                ->when(! $forStaff, fn (Builder $q) => $q->where('status', '!=', BookingStatus::Expired)))
            ->defaultSort('starts_at')
            ->columns(array_values(array_filter([
                TextColumn::make('starts_at')->label('When')->dateTime('D j M, H:i')->sortable(),
                $forStaff ? TextColumn::make('business.name')->label('Detailer')->searchable() : null,
                TextColumn::make('service.name')->label('Service')->placeholder('Removed service'),
                TextColumn::make('vehicle_registration')->label('Car')->description(fn (Booking $b) => $b->size_class->label())->searchable(),
                TextColumn::make('station.name')->label('On')->description(fn (Booking $b) => $b->mode === ServiceMode::Mobile ? $b->postcode : 'At the unit'),
                TextColumn::make('customer.name')->label('Customer')->searchable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                TextColumn::make('total_pence')->label('Total')->formatStateUsing(fn (int $state) => Format::money($state))->alignEnd(),
                $forStaff ? TextColumn::make('reference')->searchable()->toggleable(isToggledHiddenByDefault: true) : null,
            ])))
            ->filters([
                Filter::make('upcoming')->label('Coming up')->default()->query(fn (Builder $query) => $query
                    ->whereNotIn('status', [BookingStatus::Expired, BookingStatus::CancelledByCustomer, BookingStatus::CancelledByDetailer, BookingStatus::Refunded])
                    ->where('ends_at', '>=', now())),
                SelectFilter::make('status')->options(collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $s) => [$s->value => $s->label()])),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Job')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('starts_at')->label('Starts')->dateTime('l j F Y, H:i'),
                TextEntry::make('duration_min')->label('Takes')->formatStateUsing(fn (int $state) => Format::duration($state)),
                TextEntry::make('station.name')->label('On'),
                TextEntry::make('where')->label('Where')->state(fn (Booking $b) => $b->mode === ServiceMode::Mobile
                    ? collect([$b->address_line_1, $b->address_line_2, $b->town, $b->postcode])->filter()->join(', ')
                    : 'At your unit'),
                TextEntry::make('vehicle_registration')->label('Car')->formatStateUsing(fn (Booking $b) => collect([$b->vehicle_registration, $b->vehicle_description, $b->size_class->label()])->filter()->join(', ')),
                TextEntry::make('status')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
                TextEntry::make('customer_notes')->label("Customer's notes")->placeholder('None')->columnSpanFull(),
            ]),
            Section::make('Customer')->schema([
                TextEntry::make('customer.name')->label('Name'),
                TextEntry::make('customer.phone')->label('Phone')->placeholder('Not given'),
            ]),
            Section::make('Price')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->columns(2)->schema([
                    TextEntry::make('name')->hiddenLabel(),
                    TextEntry::make('price_pence')->hiddenLabel()->formatStateUsing(fn (int $state) => Format::money($state))->alignEnd(),
                ]),
                TextEntry::make('total_pence')->label('Total')->formatStateUsing(fn (int $state) => Format::money($state))->weight('bold'),
            ]),
            Section::make('Money')->columns(4)->columnSpanFull()->visible(fn (Booking $b) => $b->payment !== null)->schema([
                TextEntry::make('payment.status')->label('Payment')->formatStateUsing(fn ($state) => str($state->value)->replace('_', ' ')->ucfirst()),
                TextEntry::make('payment.refunded_pence')->label('Refunded')->formatStateUsing(fn (int $state) => Format::money($state)),
                TextEntry::make('detailer_share_pence')->label('Detailer share')->formatStateUsing(fn (int $state) => Format::money($state)),
                TextEntry::make('payout.amount_pence')->label('Paid to detailer')->formatStateUsing(fn (?int $state) => Format::money($state))->placeholder('Not yet'),
            ]),
            Section::make('Photos')->columnSpanFull()->visible(fn (Booking $b) => $b->photos()->exists())->schema([
                ImageEntry::make('before_photos')->label('Before')->state(fn (Booking $b) => $b->photos->where('stage', 'before')->pluck('path')->all())
                    ->disk(JobPhoto::disk())->visibility('private')->imageHeight(120),
                ImageEntry::make('after_photos')->label('After')->state(fn (Booking $b) => $b->photos->where('stage', 'after')->pluck('path')->all())
                    ->disk(JobPhoto::disk())->visibility('private')->imageHeight(120),
                TextEntry::make('detailer_notes')->label('Note to the customer')->placeholder('None'),
            ]),
            Section::make('Problem reported')->columnSpanFull()->visible(fn (Booking $b) => $b->issues()->exists())->schema([
                RepeatableEntry::make('issues')->hiddenLabel()->contained(false)->schema([
                    TextEntry::make('description')->label('Customer said'),
                    TextEntry::make('resolution')->label('Outcome')->placeholder('Being looked into by ESIAYI'),
                ]),
            ]),
            Section::make('History')->columnSpanFull()->collapsed()->schema([
                RepeatableEntry::make('events')->hiddenLabel()->contained(false)->columns(3)->schema([
                    TextEntry::make('to_status')->hiddenLabel()->formatStateUsing(fn (BookingStatus $state) => $state->label()),
                    TextEntry::make('created_at')->hiddenLabel()->dateTime('j M, H:i'),
                    TextEntry::make('note')->hiddenLabel()->placeholder(''),
                ]),
            ]),
        ]);
    }
}
