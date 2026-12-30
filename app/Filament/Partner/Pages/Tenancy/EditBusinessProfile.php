<?php

namespace App\Filament\Partner\Pages\Tenancy;

use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\EditTenantProfile;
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
                ->regex(DetailerBusiness::POSTCODE_PATTERN)
                ->validationMessages(['regex' => 'Enter a UK postcode, like SW1A 1AA.'])
                ->dehydrateStateUsing(fn (string $state) => DetailerBusiness::normalisePostcode($state)),
            TextInput::make('coverage_km')
                ->label('How far you travel')
                ->helperText('From your base postcode, for jobs at customers\' addresses.')
                ->numeric()
                ->suffix('km')
                ->minValue(1)
                ->maxValue(100)
                ->required($coversMobile)
                ->visible($coversMobile),
            Textarea::make('about')
                ->label('About your business')
                ->helperText('Shown to customers on your page.')
                ->rows(4)
                ->maxLength(1000)
                ->columnSpanFull(),
        ]);
    }
}
