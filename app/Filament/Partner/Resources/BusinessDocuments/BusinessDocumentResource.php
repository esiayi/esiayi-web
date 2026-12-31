<?php

namespace App\Filament\Partner\Resources\BusinessDocuments;

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\BusinessDocuments\Pages\ManageBusinessDocuments;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BusinessDocumentResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = BusinessDocument::class;

    protected static ?string $tenantRelationshipName = 'documents';

    protected static ?string $slug = 'documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'document';

    protected static ?string $recordTitleAttribute = 'original_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options(DocumentType::options())
                    ->default(DocumentType::PublicLiabilityInsurance->value)
                    ->live()
                    ->required(),
                FileUpload::make('path')
                    ->label('File')
                    ->disk(BusinessDocument::disk())
                    ->directory(fn () => 'documents/'.Filament::getTenant()->getKey())
                    ->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(10240)
                    ->storeFileNamesIn('original_name')
                    ->helperText('PDF, JPG or PNG, up to 10 MB.')
                    ->required(),
                DatePicker::make('expires_at')
                    ->label('Expires on')
                    ->required(fn (Get $get) => $get('type') === DocumentType::PublicLiabilityInsurance->value),
                Checkbox::make('covers_customer_vehicles')
                    ->label('This policy covers damage to customers\' cars while I\'m working on them')
                    ->helperText('Plain public liability cover often doesn\'t. Ask your insurer for "customers\' vehicles" or "care, custody and control" cover. ESIAYI checks this before approving you.')
                    ->visible(fn (Get $get) => $get('type') === DocumentType::PublicLiabilityInsurance->value)
                    ->accepted(fn (Get $get) => $get('type') === DocumentType::PublicLiabilityInsurance->value),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('type')
                    ->formatStateUsing(fn (DocumentType $state) => $state->label()),
                TextColumn::make('original_name')
                    ->label('File'),
                TextColumn::make('expires_at')
                    ->label('Expires')
                    ->date('j M Y')
                    ->placeholder('No expiry')
                    ->color(fn (BusinessDocument $record) => $record->isCurrent() ? null : 'danger'),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->date('j M Y'),
            ])
            ->recordActions([
                Action::make('open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (BusinessDocument $record) => $record->temporaryUrl(), shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBusinessDocuments::route('/'),
        ];
    }
}
