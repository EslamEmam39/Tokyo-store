<?php

namespace App\Filament\Resources\StoreBenefits;

use App\Filament\Resources\StoreBenefits\Pages\CreateStoreBenefit;
use App\Filament\Resources\StoreBenefits\Pages\EditStoreBenefit;
use App\Filament\Resources\StoreBenefits\Pages\ListStoreBenefits;
use App\Models\StoreBenefit;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StoreBenefitResource extends Resource
{
    protected static ?string $model = StoreBenefit::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Storefront';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-sparkles';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('text_en')->label('English text')->required()->maxLength(255),
            TextInput::make('text_ar')->label('Arabic text')->required()->maxLength(255),
            Select::make('icon')->options(['shipping' => 'Shipping', 'return' => 'Returns', 'shield' => 'Guarantee'])->required(),
            TextInput::make('sort_order')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('is_active')->label('Visible')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('text')->label('Text')->getStateUsing(fn (StoreBenefit $record) => $record->getTranslation('text', 'en'))->wrap(),
            TextColumn::make('icon'),
            TextColumn::make('sort_order')->sortable(),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStoreBenefits::route('/'), 'create' => CreateStoreBenefit::route('/create'), 'edit' => EditStoreBenefit::route('/{record}/edit')];
    }
}
