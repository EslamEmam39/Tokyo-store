<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SizeGuide;
use App\Models\SizeGuideEntry;
use Closure;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Checkbox;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Shop';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 2])->schema([
            Section::make('Product details')->columns(2)->schema([
            TextInput::make('name_en')->label('English name')->required()->maxLength(200)->rules([
                fn (?Product $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    $slug = Str::slug($value);
                    if ($slug === '' || Product::query()->where('slug', $slug)->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))->exists()) {
                        $fail('The English name must produce a unique URL slug.');
                    }
                },
            ]),
            TextInput::make('name_ar')->label('Arabic name')->required()->maxLength(255),
            Select::make('category_id')->label('Category')->options(fn () => Category::all()->mapWithKeys(fn ($item) => [$item->id => $item->getTranslation('name', 'en')]))->required()->exists('categories', 'id')->searchable(),
            Select::make('brand_id')->label('Brand')->options(fn () => Brand::all()->mapWithKeys(fn ($item) => [$item->id => $item->getTranslation('name', 'en')]))->required()->exists('brands', 'id')->searchable(),
            Toggle::make('is_active')->label('Visible in store')->default(false),
            Toggle::make('is_best_seller')->label('Show in Best Sellers')->default(false),
            Toggle::make('is_limited_drop')->label('Limited Drop')->default(false),
            Checkbox::make('send_newsletter')->label('Send email to subscribers')->default(false)->dehydrated(false)->rules([
                fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if ($value && (! $get('is_active') || ! Brand::whereKey($get('brand_id'))->where('is_active', true)->exists() || ! Category::whereKey($get('category_id'))->where('is_active', true)->exists())) {
                        $fail('The product, brand and category must be visible before sending.');
                    }
                },
            ])->columnSpanFull(),
            ]),
            Section::make('Pricing')->description('Prices are entered in piasters; 100 piasters = EGP 1.')->columns(2)->schema([
            TextInput::make('price_piasters')->label('Price (piasters; 100 = EGP 1)')->required()->integer()->minValue(0),
            TextInput::make('original_price_piasters')->label('Original price (piasters)')->integer()->minValue(0)->gte('price_piasters'),
            ]),
            Section::make('Sizes and inventory')->description('Set the stock separately for each color and size.')->schema([
            Select::make('size_guide_id')->label('Size guide')->options(fn () => SizeGuide::pluck('name', 'id'))->required()->exists('size_guides', 'id')->live()->disabled(fn (?Product $record): bool => $record !== null && $record->variants()->exists())->dehydrated(),
            Repeater::make('variants')->relationship()->mutateRelationshipDataBeforeCreateUsing(function (array $data, Get $get): array {
                $data['size_guide_id'] = $get('size_guide_id');

                return $data;
            })->schema([
                Select::make('color_id')->label('Colorway')->helperText('Choose a single or combined option from Catalog → Colors.')->options(fn () => Color::all()->mapWithKeys(fn ($item) => [$item->id => $item->getTranslation('name', 'en')]))->required()->exists('colors', 'id'),
                Select::make('size_guide_entry_id')->label('US size')->options(fn (Get $get) => SizeGuideEntry::where('size_guide_id', $get('../../size_guide_id'))->pluck('us', 'id'))->required()->exists(table: 'size_guide_entries', column: 'id', modifyRuleUsing: fn ($rule, Get $get) => $rule->where('size_guide_id', $get('../../size_guide_id'))),
                TextInput::make('sku')->required()->maxLength(255)->distinct()->unique(table: 'product_variants', column: 'sku', ignoreRecord: true),
                TextInput::make('stock')->required()->integer()->minValue(0)->default(0),
            ])->columns(['default' => 1, 'md' => 2])->defaultItems(0),
            ]),
            Section::make('Product images')->description('Upload images and optionally assign a color.')->schema([
            Repeater::make('images')->relationship()->orderColumn('sort_order')->schema([
                FileUpload::make('path')->label('Image')->image()->disk('public')->visibility('public')->directory('products')->maxSize(5120)->required(),
                Select::make('color_id')->label('Colorway (optional)')->options(fn () => Color::all()->mapWithKeys(fn ($item) => [$item->id => $item->getTranslation('name', 'en')]))->exists('colors', 'id'),
            ])->defaultItems(0),
            ]),
            Section::make('English description')->schema([
                RichEditor::make('description_en')->hiddenLabel()->toolbarButtons([['bold', 'italic', 'strike', 'link'], ['h1', 'h2'], ['blockquote', 'codeBlock', 'bulletList', 'orderedList', 'table'], ['undo', 'redo']]),
            ]),
            Section::make('Arabic description')->schema([
                RichEditor::make('description_ar')->hiddenLabel()->toolbarButtons([['bold', 'italic', 'strike', 'link'], ['h1', 'h2'], ['blockquote', 'codeBlock', 'bulletList', 'orderedList', 'table'], ['undo', 'redo']]),
            ]),
            Section::make('English product details')->schema([
                RichEditor::make('details_en')->hiddenLabel()->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
            ]),
            Section::make('Arabic product details')->schema([
                RichEditor::make('details_ar')->hiddenLabel()->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
            ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with(['images', 'brand', 'category'])->withSum('variants', 'stock'))->columns([
            ImageColumn::make('images.path')->label('Images')->disk('public')->visibility('public')->stacked(),
            TextColumn::make('name')->label('Product')->state(fn (Product $record): string => $record->getTranslation('name', 'en'))->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $query): Builder => $query->where('name->en', 'like', '%'.$search.'%')->orWhere('name->ar', 'like', '%'.$search.'%'))),
            TextColumn::make('brand.name')->label('Brand')->state(fn (Product $record): string => $record->brand->getTranslation('name', 'en')),
            TextColumn::make('category.name')->label('Category')->state(fn (Product $record): string => $record->category->getTranslation('name', 'en')),
            TextColumn::make('slug')->searchable(),
            TextColumn::make('price_piasters')->label('Price')->money('EGP', divideBy: 100)->sortable(),
            TextColumn::make('variants_sum_stock')->label('Total stock')->default(0)->sortable(),
            IconColumn::make('is_active')->label('Visible')->boolean(),
        ])->filters([
            TernaryFilter::make('is_active')->label('Visibility'),
            Filter::make('in_stock')->label('In stock')->query(fn (Builder $query): Builder => $query->whereHas('variants', fn (Builder $query): Builder => $query->where('stock', '>', 0))),
        ])->recordActions([
            ViewAction::make(),
            EditAction::make(),
            DeleteAction::make()->modalDescription('سيُحذف المنتج وخياراته وسجلات صوره نهائيًا.'),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
            Section::make('Product overview')->description('Names, classification and visibility.')->columns(2)->schema([
                TextEntry::make('name_en')->label('English name')->state(fn (Product $record): string => $record->getTranslation('name', 'en', false) ?? ''),
                TextEntry::make('name_ar')->label('Arabic name')->state(fn (Product $record): string => $record->getTranslation('name', 'ar', false) ?? ''),
                TextEntry::make('brand.name')->label('Brand'),
                TextEntry::make('category.name')->label('Category'),
                TextEntry::make('slug')->label('Product URL'),
                TextEntry::make('is_active')->label('Store visibility')->badge()->formatStateUsing(fn (bool $state): string => $state ? 'Visible' : 'Hidden')->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextEntry::make('sizeGuide.name')->label('Size guide'),
                TextEntry::make('total_stock')->label('Total stock')->state(fn (Product $record): int => (int) $record->variants()->sum('stock')),
            ])->columnSpan(['lg' => 2]),
            Section::make('Product images')->description('Images associated with this product.')->schema([
                RepeatableEntry::make('images')->schema([
                    ImageEntry::make('path')->hiddenLabel()->disk('public')->visibility('public')->imageSize(100)
                        ->action(Action::make('previewImage')
                            ->modalHeading('Product image')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Close')
                            ->modalContent(fn (ProductImage $record) => view('filament.products.image-preview', ['path' => $record->path]))),
                    TextEntry::make('color.name')->label('Color')->badge()->color('gray')->placeholder('All colors'),
                ])->columns(1)->grid(['default' => 2])->contained(false)->placeholder('No product images yet.'),
            ])->columnSpan(['lg' => 1]),
            ])->columnSpanFull(),
            Section::make('Pricing')->description('Prices in Egyptian pounds.')->columns(2)->schema([
                TextEntry::make('price_piasters')->label('Price')->money('EGP', divideBy: 100),
                TextEntry::make('original_price_piasters')->label('Original price')->money('EGP', divideBy: 100)->placeholder('—'),
            ])->columnSpanFull(),
            Section::make('Description')->columns(2)->schema([
                TextEntry::make('description_en')->label('English')->state(fn (Product $record): string => $record->getTranslation('description', 'en', false) ?? '')->html()->placeholder('No description'),
                TextEntry::make('description_ar')->label('Arabic')->state(fn (Product $record): string => $record->getTranslation('description', 'ar', false) ?? '')->html()->placeholder('No description'),
            ])->columnSpanFull(),
            Section::make('Sizes and inventory')->description('Stock for each color and size combination.')->schema([
                RepeatableEntry::make('variants')->schema([
                    TextEntry::make('color.name')->label('Color'),
                    TextEntry::make('sizeGuideEntry.us')->label('US size'),
                    TextEntry::make('sizeGuideEntry.eu')->label('EU size')->placeholder('—'),
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('stock')->label('Stock'),
                ])->columns(['default' => 2, 'lg' => 5])->placeholder('No color or size options yet.'),
            ])->columnSpanFull(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/'), 'create' => CreateProduct::route('/create'), 'view' => ViewProduct::route('/{record}'), 'edit' => EditProduct::route('/{record}/edit')];
    }
}
