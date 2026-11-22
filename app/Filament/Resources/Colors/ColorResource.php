<?php

namespace App\Filament\Resources\Colors;

use App\Filament\Resources\Colors\Pages\CreateColor;
use App\Filament\Resources\Colors\Pages\EditColor;
use App\Filament\Resources\Colors\Pages\ListColors;
use App\Models\Color;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\QueryException;

class ColorResource extends Resource
{
    protected static ?string $model = Color::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('English name')->required()->maxLength(255),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
            TextInput::make('code')->label('Color code')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('hex_code')->label('Display color (HEX)')->placeholder('#FF0000')->nullable()->regex('/^#[0-9a-fA-F]{6}$/')->maxLength(7),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('English name')->state(fn (Color $record): string => $record->getTranslation('name', 'en')),
            TextColumn::make('name_ar')->label('Arabic name')->state(fn (Color $record): string => $record->getTranslation('name', 'ar')),
            TextColumn::make('code')->searchable(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make()->action(function (Color $record, DeleteAction $action): void {
                try {
                    $record->delete();
                } catch (QueryException $exception) {
                    $state = $exception->errorInfo[0] ?? null;
                    $driverCode = (int) ($exception->errorInfo[1] ?? 0);
                    if ($state !== '23503' && ! ($state === '23000' && in_array($driverCode, [19, 1451], true))) {
                        throw $exception;
                    }

                    Notification::make()->title('لا يمكن حذف اللون')->body('اللون مرتبط بخيارات منتجات أو صور. أزل ارتباطاته أولًا.')->danger()->send();
                    $action->halt();
                }

                $action->success();
            }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListColors::route('/'), 'create' => CreateColor::route('/create'), 'edit' => EditColor::route('/{record}/edit')];
    }
}
