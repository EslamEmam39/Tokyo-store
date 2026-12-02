<?php

namespace App\Filament\Resources\AnnouncementItems;

use App\Filament\Resources\AnnouncementItems\Pages\CreateAnnouncementItem;
use App\Filament\Resources\AnnouncementItems\Pages\EditAnnouncementItem;
use App\Filament\Resources\AnnouncementItems\Pages\ListAnnouncementItems;
use App\Models\StoreSettings\AnnouncementItem;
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

class AnnouncementItemResource extends Resource
{
    protected static ?string $model = AnnouncementItem::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Storefront';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('text_en')->label('English text')->required()->maxLength(255),
            TextInput::make('text_ar')->label('Arabic text')->required()->maxLength(255),
            Select::make('icon')->options(['truck' => 'Shipping', 'tag' => 'Offer', 'info' => 'Information', 'help' => 'Help', 'package' => 'Order'])->nullable(),
            TextInput::make('url')->label('Link (optional)')->maxLength(2048)->regex('~^(https://|/(?!/))~i'),
            TextInput::make('copy_code')->label('Copyable code (optional)')->maxLength(100),
            TextInput::make('sort_order')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('is_active')->default(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('text')->state(fn (AnnouncementItem $record): string => $record->getTranslation('text', 'en')),
            TextColumn::make('icon'), TextColumn::make('sort_order')->sortable(), IconColumn::make('is_active')->boolean(),
        ])->defaultSort('sort_order')->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAnnouncementItems::route('/'), 'create' => CreateAnnouncementItem::route('/create'), 'edit' => EditAnnouncementItem::route('/{record}/edit')];
    }
}
