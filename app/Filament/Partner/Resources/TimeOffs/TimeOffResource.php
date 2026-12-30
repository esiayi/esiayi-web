<?php

namespace App\Filament\Partner\Resources\TimeOffs;

use App\Domain\Scheduling\Models\TimeOff;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\TimeOffs\Pages\ManageTimeOffs;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimeOffResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = TimeOff::class;

    protected static ?string $tenantRelationshipName = 'timeOff';

    protected static ?string $slug = 'time-off';

    protected static ?string $navigationLabel = 'Time off';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'time off';

    protected static ?string $pluralModelLabel = 'time off';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('station_id')
                    ->label('Applies to')
                    ->relationship('station', 'name', fn (Builder $query) => $query->whereBelongsTo(Filament::getTenant(), 'business'))
                    ->placeholder('The whole business')
                    ->columnSpanFull(),
                DateTimePicker::make('starts_at')
                    ->label('From')
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('Until')
                    ->seconds(false)
                    ->after('starts_at')
                    ->validationMessages(['after' => 'Must be later than the start.'])
                    ->required(),
                TextInput::make('reason')
                    ->placeholder('Holiday')
                    ->maxLength(120)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('station'))
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('station.name')
                    ->label('Applies to')
                    ->placeholder('The whole business'),
                TextColumn::make('starts_at')
                    ->label('From')
                    ->dateTime('D j M Y, H:i'),
                TextColumn::make('ends_at')
                    ->label('Until')
                    ->dateTime('D j M Y, H:i'),
                TextColumn::make('reason'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTimeOffs::route('/'),
        ];
    }
}
