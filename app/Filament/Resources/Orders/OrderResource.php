<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\OrderItem;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Orders';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query): Builder => $query->with('address'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->label('Order')->searchable()->copyable(),
                TextColumn::make('address.recipient_name')->label('Recipient')->searchable(),
                TextColumn::make('address.contact_phone')->label('Phone')->searchable(),
                TextColumn::make('created_at')->label('Placed')->dateTime('d M Y H:i', 'Africa/Cairo')->sortable(),
                TextColumn::make('total_piasters')->label('Total')->money('EGP', divideBy: 100)->sortable(),
                TextColumn::make('payment_method')->label('Payment')->formatStateUsing(fn (string $state): string => $state === 'cash_on_delivery' ? 'Cash on delivery' : $state),
                TextColumn::make('payment_status')->label('Payment status')->badge(),
                TextColumn::make('status')->badge(),
            ])->filters([
                SelectFilter::make('status')->options(['pending' => 'Pending']),
                Filter::make('placed_at')->schema([
                    DatePicker::make('from')->label('From'),
                    DatePicker::make('until')->label('Until')->afterOrEqual('from'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($date, 'Africa/Cairo')->startOfDay()->utc()))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->where('created_at', '<', \Illuminate\Support\Carbon::parse($date, 'Africa/Cairo')->addDay()->startOfDay()->utc()))),
            ])->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order')->schema([
                Grid::make(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('number')->label('Order number')->copyable(),
                TextEntry::make('status')->badge(),
                TextEntry::make('created_at')->label('Placed')->dateTime('d M Y H:i', 'Africa/Cairo'),
                ]),
                Grid::make(['default' => 1, 'md' => 3])->extraAttributes(['class' => 'order-details-divider'])->schema([
                TextEntry::make('payment_method')->label('Payment method')->formatStateUsing(fn (string $state): string => $state === 'cash_on_delivery' ? 'Cash on delivery' : $state),
                TextEntry::make('payment_status')->badge(),
                TextEntry::make('customer_type')->label('Customer')->state(fn (Order $record): string => $record->user_id ? 'Registered customer' : 'Guest or removed account'),
                ]),
            ]),
            Section::make('Contact and shipping address')->schema([
                Grid::make(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('address.recipient_name')->label('Recipient'),
                TextEntry::make('address.contact_phone')->label('Phone'),
                TextEntry::make('address.contact_email')->label('Email'),
                ]),
                Grid::make(['default' => 1, 'md' => 2])->extraAttributes(['class' => 'order-details-divider'])->schema([
                TextEntry::make('governorate_snapshot')->label('Governorate')->state(fn (Order $record): string => $record->address?->governorate_name['en'] ?? $record->address?->governorate_name['ar'] ?? '—'),
                TextEntry::make('city_snapshot')->label('City')->state(fn (Order $record): string => $record->address?->city_name['en'] ?? $record->address?->city_name['ar'] ?? '—'),
                TextEntry::make('address.district')->placeholder('—'),
                TextEntry::make('address.street_address')->label('Street address'),
                TextEntry::make('address.building')->placeholder('—'),
                TextEntry::make('address.apartment')->placeholder('—'),
                ]),
                Grid::make(1)->extraAttributes(['class' => 'order-details-divider'])->schema([
                    TextEntry::make('address.delivery_notes')->label('Delivery notes')->placeholder('—'),
                ]),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->extraAttributes(['class' => 'order-details-items'])->columns(['default' => 1, 'md' => 4])->schema([
                    TextEntry::make('product_snapshot')->label('Product')->state(fn (OrderItem $record): string => $record->product_name['en'] ?? $record->product_name['ar'] ?? '—'),
                    TextEntry::make('brand_snapshot')->label('Brand')->state(fn (OrderItem $record): string => $record->brand_name['en'] ?? $record->brand_name['ar'] ?? '—'),
                    TextEntry::make('color_snapshot')->label('Color')->state(fn (OrderItem $record): string => $record->color_name['en'] ?? $record->color_name['ar'] ?? '—'),
                    TextEntry::make('size_us')->label('US size'),
                    TextEntry::make('sku')->label('SKU'),
                    TextEntry::make('quantity'),
                    TextEntry::make('unit_price_piasters')->label('Unit price')->money('EGP', divideBy: 100),
                    TextEntry::make('line_total_piasters')->label('Total')->money('EGP', divideBy: 100),
                ]),
            ]),
            Section::make('Order summary')->schema([
                Grid::make(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('subtotal_piasters')->label('Subtotal')->money('EGP', divideBy: 100),
                TextEntry::make('discount_piasters')->label('Discount')->money('EGP', divideBy: 100),
                TextEntry::make('shipping_piasters')->label('Shipping')->money('EGP', divideBy: 100),
                ]),
                Grid::make(1)->extraAttributes(['class' => 'order-details-divider'])->schema([
                TextEntry::make('total_piasters')->label('Total')->money('EGP', divideBy: 100),
                ]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOrders::route('/'), 'view' => ViewOrder::route('/{record}')];
    }
}
