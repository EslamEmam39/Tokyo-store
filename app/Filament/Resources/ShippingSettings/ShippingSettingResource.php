<?php

namespace App\Filament\Resources\ShippingSettings;

use App\Filament\Resources\ShippingSettings\Pages\CreateShippingSetting;
use App\Filament\Resources\ShippingSettings\Pages\EditShippingSetting;
use App\Filament\Resources\ShippingSettings\Pages\ListShippingSettings;
use App\Models\ShippingSetting;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShippingSettingResource extends Resource
{
    protected static ?string $model = ShippingSetting::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Shipping';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return parent::canCreate() && ! ShippingSetting::whereKey(1)->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('free_shipping_threshold_piasters')->label('Free shipping minimum (EGP)')->helperText('Leave empty to disable free shipping.')->numeric()->minValue(0.01)->maxValue(42949672.95)->step(0.01)->regex('/^\d{1,8}(\.\d{1,2})?$/')->formatStateUsing(fn ($state) => $state === null ? null : number_format((int) $state / 100, 2, '.', ''))->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round((float) $state * 100)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('free_shipping_threshold_piasters')->label('Free shipping minimum (EGP)')->formatStateUsing(fn ($state): string => $state === null ? 'Disabled' : number_format((int) $state / 100, 2))->placeholder('Disabled'),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListShippingSettings::route('/'), 'create' => CreateShippingSetting::route('/create'), 'edit' => EditShippingSetting::route('/{record}/edit')];
    }
}
