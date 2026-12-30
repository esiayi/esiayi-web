<?php

namespace App\Filament\Partner\Pages\Tenancy;

use App\Support\Postcodes;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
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
        ]);
    }
}
