<?php

namespace App\Filament\Resources\SocialLinks;

use App\Filament\Resources\SocialLinks\Pages\EditSocialLink;
use App\Filament\Resources\SocialLinks\Pages\CreateSocialLink;
use App\Filament\Resources\SocialLinks\Pages\ListSocialLinks;
use App\Models\StoreSettings\SocialLink;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SocialLinkResource extends Resource
{
    protected static ?string $model = SocialLink::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Storefront';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-share';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('platform')->options(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X'])->required()->unique(ignoreRecord: true)->disabledOn('edit')->dehydrated(fn ($operation): bool => $operation === 'create'),
            TextInput::make('url')->url()->maxLength(2048)->regex('/^https:\/\//i')->required(fn (Get $get): bool => (bool) $get('is_active')),
            Toggle::make('is_active')->live(),
            TextInput::make('sort_order')->required()->integer()->minValue(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('platform'), TextColumn::make('url')->limit(50), IconColumn::make('is_active')->boolean(), TextColumn::make('sort_order')->sortable()])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSocialLinks::route('/'), 'create' => CreateSocialLink::route('/create'), 'edit' => EditSocialLink::route('/{record}/edit')];
    }
}
