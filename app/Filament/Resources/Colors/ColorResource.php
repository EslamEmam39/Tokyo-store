<?php

namespace App\Filament\Resources\Colors;

use App\Filament\Resources\Colors\Pages\CreateColor;
use App\Filament\Resources\Colors\Pages\EditColor;
use App\Filament\Resources\Colors\Pages\ListColors;
use App\Models\Color;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Closure;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-swatch';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('English name')->required()->maxLength(255),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
            TextInput::make('hex_code')->label('Display color (HEX)')->placeholder('#FF0000')->nullable()->regex('/^#[0-9a-fA-F]{6}$/')->maxLength(7),
            Select::make('primary_color_id')->label('First base color (optional)')->helperText('For a combined option such as White / Black, choose White here.')->options(fn (?Color $record) => Color::query()->whereNull('primary_color_id')->whereNull('secondary_color_id')->when($record, fn ($query) => $query->whereKeyNot($record->id))->get()->mapWithKeys(fn (Color $color) => [$color->id => $color->getTranslation('name', 'en')]))->searchable()->nullable()->live()->rules([
                fn (?Color $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($value && ! Color::whereKey($value)->whereNull('primary_color_id')->whereNull('secondary_color_id')->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists()) $fail('Choose a different base color.');
                    if ($value && $record && Color::where(fn ($query) => $query->where('primary_color_id', $record->id)->orWhere('secondary_color_id', $record->id))->exists()) $fail('This base color is used by another color option.');
                },
            ]),
            Select::make('secondary_color_id')->label('Second base color (optional)')->helperText('Choose Black for White / Black. Leave empty for a single color.')->options(fn (?Color $record) => Color::query()->whereNull('primary_color_id')->whereNull('secondary_color_id')->when($record, fn ($query) => $query->whereKeyNot($record->id))->get()->mapWithKeys(fn (Color $color) => [$color->id => $color->getTranslation('name', 'en')]))->searchable()->nullable()->rules([
                fn (Get $get, ?Color $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                    if ($value && (! $get('primary_color_id') || (int) $value === (int) $get('primary_color_id') || ! Color::whereKey($value)->whereNull('primary_color_id')->whereNull('secondary_color_id')->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists())) $fail('Choose a different base color and select the first color.');
                },
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('English name')->state(fn (Color $record): string => $record->getTranslation('name', 'en')),
            TextColumn::make('name_ar')->label('Arabic name')->state(fn (Color $record): string => $record->getTranslation('name', 'ar')),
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
