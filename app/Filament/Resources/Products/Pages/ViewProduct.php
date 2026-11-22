<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string
    {
        return $this->record->getTranslation('name', 'en', false) ?: 'Product details';
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}
