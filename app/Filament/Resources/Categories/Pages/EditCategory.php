<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['name_en'] = $this->record->getTranslation('name', 'en', false);
        $data['name_ar'] = $this->record->getTranslation('name', 'ar', false);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        $data['slug'] = Str::slug($data['name_en']);
        unset($data['name_en'], $data['name_ar']);

        return $data;
    }
}
