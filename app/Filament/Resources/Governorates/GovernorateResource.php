<?php

namespace App\Filament\Resources\Governorates;

use App\Filament\Resources\Governorates\Pages\CreateGovernorate;
use App\Filament\Resources\Governorates\Pages\EditGovernorate;
use App\Filament\Resources\Governorates\Pages\ListGovernorates;
use App\Models\Governorate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GovernorateResource extends Resource
{
    protected static ?string $model = Governorate::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Shipping';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Code')->required()->alphaDash()->maxLength(100)->unique(ignoreRecord: true),
            TextInput::make('name_en')->label('English name')->required()->maxLength(255),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(),
            TextColumn::make('name_en')->label('English name')->state(fn (Governorate $record): string => $record->getTranslation('name', 'en', false) ?? ''),
            TextColumn::make('name_ar')->label('Arabic name')->state(fn (Governorate $record): string => $record->getTranslation('name', 'ar', false) ?? ''),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListGovernorates::route('/'), 'create' => CreateGovernorate::route('/create'), 'edit' => EditGovernorate::route('/{record}/edit')];
    }
}
