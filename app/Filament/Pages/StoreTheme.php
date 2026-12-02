<?php

namespace App\Filament\Pages;

use App\Models\StoreSettings\StoreSetting;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class StoreTheme extends Page
{
    protected static string | \UnitEnum | null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Store Theme';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-paint-brush';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.store-theme';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessPanel(Filament::getPanel('admin')) ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill(StoreSetting::findOrFail(1)->only(['active_theme', 'theme_starts_at', 'theme_ends_at', 'theme_promo_text', 'theme_promo_code']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('active_theme')->label('Theme')->options([
                'default' => 'Default',
                'black-friday' => 'Black Friday',
                'white-friday' => 'White Friday',
            ])->required()->in(['default', 'black-friday', 'white-friday']),
            DateTimePicker::make('theme_starts_at')->label('Starts at (Cairo time)')->timezone('Africa/Cairo')->seconds(false),
            DateTimePicker::make('theme_ends_at')->label('Ends at (Cairo time)')->timezone('Africa/Cairo')->seconds(false)->after(fn (Get $get): string => $get('theme_starts_at') ?: '1900-01-01'),
            TextInput::make('theme_promo_text')->label('Promotion text')->maxLength(255),
            TextInput::make('theme_promo_code')->label('Promotion code')->maxLength(100),
        ])->statePath('data')->columns(2);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        StoreSetting::findOrFail(1)->update($this->form->getState());
        Notification::make()->title('Store theme saved')->success()->send();
    }
}
