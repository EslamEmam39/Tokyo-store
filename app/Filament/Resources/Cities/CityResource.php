<?php

namespace App\Filament\Resources\Cities;

use App\Filament\Resources\Cities\Pages\CreateCity;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Filament\Resources\Cities\Pages\ListCities;
use App\Models\City;
use App\Models\Governorate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Closure;
use Illuminate\Support\Str;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Shipping';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('governorate_id')->label('Governorate')
                ->options(fn (): array => Governorate::all()->mapWithKeys(fn (Governorate $item): array => [$item->id => $item->getTranslation('name', 'en')])->all())
                ->required()->exists(table: 'governorates', column: 'id')->searchable()->live()
                ->disabled(fn (?City $record): bool => $record !== null),
            TextInput::make('name_en')->label('English name')->required()->maxLength(255)->rules([
                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (Str::slug((string) $value) === '') {
                        $fail('The English name must contain letters or numbers.');
                    }
                },
            ]),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
            Toggle::make('is_active')->label('Available')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('governorate.name')->label('Governorate')->state(fn (City $record): string => $record->governorate->getTranslation('name', 'en')),
            TextColumn::make('code')->searchable(),
            TextColumn::make('name_en')->label('English name')->state(fn (City $record): string => $record->getTranslation('name', 'en', false) ?? ''),
            TextColumn::make('name_ar')->label('Arabic name')->state(fn (City $record): string => $record->getTranslation('name', 'ar', false) ?? ''),
            IconColumn::make('is_active')->label('Available')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCities::route('/'), 'create' => CreateCity::route('/create'), 'edit' => EditCity::route('/{record}/edit')];
    }
}
