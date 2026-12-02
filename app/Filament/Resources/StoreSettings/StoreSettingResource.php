<?php

namespace App\Filament\Resources\StoreSettings;

use App\Filament\Resources\StoreSettings\Pages\EditStoreSetting;
use App\Filament\Resources\StoreSettings\Pages\ListStoreSettings;
use App\Models\StoreSettings\StoreSetting;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StoreSettingResource extends Resource
{
    protected static ?string $model = StoreSetting::class;
    protected static string | \UnitEnum | null $navigationGroup = 'Settings';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('English store name')->required()->maxLength(255),
            TextInput::make('name_ar')->label('Arabic store name')->required()->maxLength(255),
            TextInput::make('tagline_en')->label('English tagline')->required()->maxLength(255),
            TextInput::make('tagline_ar')->label('Arabic tagline')->required()->maxLength(255),
            FileUpload::make('logo')->image()->disk('public')->directory('settings')->maxSize(5120),
            FileUpload::make('favicon')->image()->disk('public')->directory('settings')->maxSize(1024),
            Textarea::make('footer_description_en')->label('English footer description')->required()->maxLength(1000),
            Textarea::make('footer_description_ar')->label('Arabic footer description')->required()->maxLength(1000),
            TextInput::make('contact_email')->email()->maxLength(255),
            TextInput::make('contact_phone')->tel()->maxLength(30)->regex('/^[+0-9 ()-]+$/'),
            TextInput::make('whatsapp_phone')->tel()->maxLength(30)->regex('/^\+?[0-9]{7,20}$/'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')->state(fn (StoreSetting $record): string => $record->getTranslation('name', 'en'))])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStoreSettings::route('/'), 'edit' => EditStoreSetting::route('/{record}/edit')];
    }
}
