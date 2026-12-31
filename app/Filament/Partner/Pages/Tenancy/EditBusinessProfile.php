<?php

namespace App\Filament\Partner\Pages\Tenancy;

use App\Support\Postcodes;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class EditBusinessProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Business profile';
    }

    public function form(Schema $schema): Schema
    {
        $coversMobile = Filament::getTenant()->service_mode->coversMobile();
        $coversUnit = Filament::getTenant()->service_mode->coversUnit();

        return $schema->columns(2)->components([
            TextInput::make('name')
                ->label('Business name')
                ->required()
                ->maxLength(120),
            TextInput::make('phone')
                ->tel()
                ->maxLength(30),
            TextInput::make('base_postcode')
                ->label('Base postcode')
                ->required()
                ->regex(Postcodes::PATTERN)
                ->validationMessages(['regex' => 'Enter a UK postcode, like SW1A 1AA.'])
                ->dehydrateStateUsing(fn (string $state) => Postcodes::normalise($state)),
            TextInput::make('coverage_miles')
                ->label('How far you travel')
                ->helperText('From your base postcode, for jobs at customers\' addresses.')
                ->numeric()
                ->suffix('miles')
                ->minValue(1)
                ->maxValue(60)
                ->required($coversMobile)
                ->visible($coversMobile),
            TextInput::make('unit_address')
                ->label('Unit address')
                ->helperText('Street and town. Customers bringing their car see this after booking.')
                ->maxLength(200)
                ->required($coversUnit)
                ->visible($coversUnit),
            FileUpload::make('cover_photo_path')
                ->label('Cover photo')
                ->helperText('A photo of your work or your van. Shown on your page and in search.')
                ->image()
                ->imageAspectRatio('16:9')
                ->automaticallyCropImagesToAspectRatio()
                ->disk(config('filesystems.media_disk'))
                ->directory('covers')
                ->visibility('public')
                ->maxSize(8192)
                ->columnSpanFull(),
            Textarea::make('about')
                ->label('About your business')
                ->helperText('Shown to customers on your page.')
                ->rows(4)
                ->maxLength(1000)
                ->columnSpanFull(),
            Checkbox::make('no_run_off_confirmed_at')
                ->label('I use waterless products or collect my waste water, so no detergent goes into street drains')
                ->helperText('Street drains run straight to rivers, and polluting them can mean an unlimited fine. Customers see "No run-off" on your page.')
                ->formatStateUsing(fn ($state) => (bool) $state)
                ->dehydrateStateUsing(fn ($state) => $state ? (Filament::getTenant()->no_run_off_confirmed_at ?? now()) : null)
                ->accepted($coversMobile)
                ->visible($coversMobile)
                ->columnSpanFull(),
            Section::make('Booking rules')
                ->description('How much notice you need, and how far ahead customers can book you.')
                ->columns(2)
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Select::make('min_notice_minutes')
                        ->label('Minimum notice')
                        ->placeholder('Standard: '.(config('bookings.min_notice_minutes') / 60).' hours')
                        ->options([60 => '1 hour', 120 => '2 hours', 240 => '4 hours', 720 => '12 hours', 1440 => '1 day', 2880 => '2 days']),
                    Select::make('max_days_ahead')
                        ->label('Customers can book up to')
                        ->placeholder('Standard: '.config('bookings.max_days_ahead').' days ahead')
                        ->options([14 => '2 weeks ahead', 28 => '4 weeks ahead', 60 => '2 months ahead', 90 => '3 months ahead']),
                ]),
            Section::make('For HMRC')
                ->description('UK law requires platforms to report what each business earned through them to HMRC every January. We keep these details private and use them only for that.')
                ->columns(2)
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Select::make('legal_type')
                        ->label('You trade as')
                        ->options(['sole_trader' => 'A sole trader', 'company' => 'A limited company or LLP'])
                        ->live(),
                    TextInput::make('registered_address')
                        ->label(fn (Get $get) => $get('legal_type') === 'company' ? 'Registered office address' : 'Home or business address')
                        ->maxLength(255),
                    TextInput::make('company_number')
                        ->label('Company number')
                        ->maxLength(20)
                        ->visible(fn (Get $get) => $get('legal_type') === 'company'),
                    DatePicker::make('owner_date_of_birth')
                        ->label('Your date of birth')
                        ->maxDate(now()->subYears(16))
                        ->visible(fn (Get $get) => $get('legal_type') === 'sole_trader'),
                    TextInput::make('owner_ni_number')
                        ->label('National Insurance number')
                        ->placeholder('AB 12 34 56 C')
                        ->regex('/^\s*[A-CEGHJ-PR-TW-Z]{2}\s*\d{2}\s*\d{2}\s*\d{2}\s*[A-D]\s*$/i')
                        ->validationMessages(['regex' => 'Enter a National Insurance number, like AB 12 34 56 C.'])
                        ->dehydrateStateUsing(fn (?string $state) => $state ? strtoupper(preg_replace('/\s+/', '', $state)) : null)
                        ->visible(fn (Get $get) => $get('legal_type') === 'sole_trader'),
                    TextInput::make('owner_utr')
                        ->label('Or your UTR')
                        ->helperText('Your 10-digit Unique Taxpayer Reference, if you have no National Insurance number.')
                        ->regex('/^\s*\d{5}\s*\d{5}\s*$/')
                        ->validationMessages(['regex' => 'A UTR is 10 digits.'])
                        ->dehydrateStateUsing(fn (?string $state) => $state ? preg_replace('/\s+/', '', $state) : null)
                        ->visible(fn (Get $get) => $get('legal_type') === 'sole_trader'),
                    TextInput::make('vat_number')
                        ->label('VAT number, if you\'re VAT registered')
                        ->helperText('Shown on customers\' receipts.')
                        ->placeholder('GB123456789')
                        ->maxLength(20),
                ]),
        ]);
    }
}
