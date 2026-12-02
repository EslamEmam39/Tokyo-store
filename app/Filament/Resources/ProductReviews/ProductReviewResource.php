<?php

namespace App\Filament\Resources\ProductReviews;

use App\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Models\ProductReview;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductReviewResource extends Resource
{
    protected static ?string $model = ProductReview::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Customer Feedback';

    protected static ?int $navigationSort = 1;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('product'))->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('product.name')->label('Product')->state(fn (ProductReview $record): string => $record->product->getTranslation('name', 'en'))->limit(24)->tooltip(fn (ProductReview $record): string => $record->product->getTranslation('name', 'en')),
            TextColumn::make('author')->searchable()->limit(22)->tooltip(fn (ProductReview $record): string => $record->author),
            TextColumn::make('rating')->sortable()->suffix(' / 5')->badge()->color(fn (int $state): string => $state >= 4 ? 'success' : ($state === 3 ? 'warning' : 'danger')),
            TextColumn::make('title')->label('Review')->searchable()->limit(30)->description(fn (ProductReview $record): string => \Illuminate\Support\Str::limit($record->body, 65)),
            TextColumn::make('created_at')->label('Submitted')->date('d M Y')->sortable(),
        ])->filters([
            SelectFilter::make('rating')->options([1 => '1 star', 2 => '2 stars', 3 => '3 stars', 4 => '4 stars', 5 => '5 stars']),
        ])->recordActions([ViewAction::make(), DeleteAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('product.name')->label('Product')->state(fn (ProductReview $record): string => $record->product->getTranslation('name', 'en')),
            TextEntry::make('author'),
            TextEntry::make('rating')->suffix(' / 5'),
            TextEntry::make('title'),
            TextEntry::make('body')->columnSpanFull(),
            TextEntry::make('created_at')->dateTime(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListProductReviews::route('/')];
    }
}
