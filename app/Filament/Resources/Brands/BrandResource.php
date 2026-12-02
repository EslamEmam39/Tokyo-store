<?php

namespace App\Filament\Resources\Brands;

use App\Filament\Resources\Brands\Pages\CreateBrand;
use App\Filament\Resources\Brands\Pages\EditBrand;
use App\Filament\Resources\Brands\Pages\ListBrands;
use App\Models\Brand;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Catalog';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('English name')->required()->maxLength(200)->rules([
                fn (?Brand $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $slug = Str::slug($value);
                    if ($slug === '' || Brand::query()->where('slug', $slug)->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                        $fail('The English name must produce a unique URL slug.');
                    }
                },
            ]),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('English name')->state(fn (Brand $record): string => $record->getTranslation('name', 'en', false) ?? '')
                ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $query): Builder => $query->where('name->en', 'like', '%'.$search.'%')->orWhere('name->ar', 'like', '%'.$search.'%'))),
            TextColumn::make('name_ar')->label('Arabic name')->state(fn (Brand $record): string => $record->getTranslation('name', 'ar', false) ?? ''),
            TextColumn::make('slug')->searchable(),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([
            EditAction::make(),
            DeleteAction::make()->action(function (Brand $record, DeleteAction $action): void {
                try {
                    $record->delete();
                } catch (QueryException $exception) {
                    $state = $exception->errorInfo[0] ?? null;
                    $driverCode = (int) ($exception->errorInfo[1] ?? 0);
                    if ($state !== '23503' && ! ($state === '23000' && in_array($driverCode, [19, 1451], true))) {
                        throw $exception;
                    }

                    Notification::make()->title('لا يمكن حذف العلامة التجارية')->body('العلامة مرتبطة بمنتجات. انقل المنتجات إلى علامة أخرى أولًا.')->danger()->send();
                    $action->halt();
                }

                $action->success();
            }),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBrands::route('/'),
            'create' => CreateBrand::route('/create'),
            'edit' => EditBrand::route('/{record}/edit'),
        ];
    }
}
