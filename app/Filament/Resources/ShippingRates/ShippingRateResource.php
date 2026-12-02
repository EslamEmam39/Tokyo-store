<?php

namespace App\Filament\Resources\ShippingRates;

use App\Filament\Resources\ShippingRates\Pages\CreateShippingRate;
use App\Filament\Resources\ShippingRates\Pages\EditShippingRate;
use App\Filament\Resources\ShippingRates\Pages\ListShippingRates;
use App\Models\Governorate;
use App\Models\ShippingRate;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShippingRateResource extends Resource
{
    protected static ?string $model = ShippingRate::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Shipping';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('governorate_id')->label('Governorate')->options(fn (): array => Governorate::all()->mapWithKeys(fn (Governorate $item): array => [$item->id => $item->getTranslation('name', 'en')])->all())->required()->unique(ignoreRecord: true)->searchable(),
            Toggle::make('is_active')->label('Delivery available')->default(false)->live(),
            TextInput::make('price_piasters')->label('Shipping price (EGP)')->numeric()->minValue(0)->maxValue(42949672.95)->step(0.01)->regex('/^\d{1,8}(\.\d{1,2})?$/')->required(fn (Get $get): bool => (bool) $get('is_active'))->formatStateUsing(fn ($state) => $state === null ? null : number_format((int) $state / 100, 2, '.', ''))->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round((float) $state * 100)),
            TextInput::make('min_days')->label('Minimum delivery days')->integer()->minValue(1)->maxValue(365)->requiredWith('max_days'),
            TextInput::make('max_days')->label('Maximum delivery days')->integer()->minValue(1)->maxValue(365)->requiredWith('min_days')->gte('min_days'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('governorate.name')->label('Governorate')->state(fn (ShippingRate $record): string => $record->governorate->getTranslation('name', 'en')),
            TextColumn::make('price_piasters')->label('Price (EGP)')->formatStateUsing(fn ($state): string => $state === null ? '—' : number_format((int) $state / 100, 2)),
            TextColumn::make('min_days')->label('Min days'),
            TextColumn::make('max_days')->label('Max days'),
            IconColumn::make('is_active')->label('Available')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListShippingRates::route('/'), 'create' => CreateShippingRate::route('/create'), 'edit' => EditShippingRate::route('/{record}/edit')];
    }
}
