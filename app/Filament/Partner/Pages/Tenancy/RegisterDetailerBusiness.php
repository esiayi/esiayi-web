<?php

namespace App\Filament\Partner\Pages\Tenancy;

use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RegisterDetailerBusiness extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Set up your business';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Business name')
                ->required()
                ->maxLength(120),
            Select::make('service_mode')
                ->label('Where you work')
                ->options(collect(ServiceMode::cases())->mapWithKeys(fn (ServiceMode $m) => [$m->value => $m->label()]))
                ->required(),
            TextInput::make('base_postcode')
                ->label('Base postcode')
                ->helperText('Your unit, or where you start your day if you only work at customers\' addresses.')
                ->required()
                ->regex(DetailerBusiness::POSTCODE_PATTERN)
                ->validationMessages(['regex' => 'Enter a UK postcode, like SW1A 1AA.'])
                ->dehydrateStateUsing(fn (string $state) => DetailerBusiness::normalisePostcode($state)),
        ]);
    }

    protected function handleRegistration(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $business = DetailerBusiness::create([
                ...$data,
                'slug' => DetailerBusiness::uniqueSlug($data['name']),
            ]);
            $business->addMember(auth()->user(), MemberRole::Owner);

            return $business;
        });
    }
}
