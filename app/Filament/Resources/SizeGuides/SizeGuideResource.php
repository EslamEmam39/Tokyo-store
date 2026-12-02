<?php

namespace App\Filament\Resources\SizeGuides;

use App\Filament\Resources\SizeGuides\Pages\CreateSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\EditSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\ListSizeGuides;
use App\Models\SizeGuide;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SizeGuideResource extends Resource
{
    protected static ?string $model = SizeGuide::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Catalog';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrows-pointing-out';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255)->unique(ignoreRecord: true),
            Repeater::make('entries')->relationship()->schema([
                TextInput::make('us')->label('US')->required()->maxLength(20)->distinct(),
                TextInput::make('uk')->label('UK')->maxLength(20),
                TextInput::make('eu')->label('EU')->maxLength(20),
                TextInput::make('cm')->label('CM')->numeric()->minValue(0)->maxValue(999.99),
            ])->minItems(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->searchable()])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSizeGuides::route('/'), 'create' => CreateSizeGuide::route('/create'), 'edit' => EditSizeGuide::route('/{record}/edit')];
    }
}
