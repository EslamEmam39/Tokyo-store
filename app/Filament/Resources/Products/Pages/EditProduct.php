<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Str;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->modalDescription('سيُحذف المنتج وخياراته وسجلات صوره نهائيًا.')];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['name', 'description'] as $field) {
            foreach (['en', 'ar'] as $locale) {
                $data[$field.'_'.$locale] = $this->record->getTranslation($field, $locale, false);
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        $data['description'] = ['en' => $data['description_en'] ?? '', 'ar' => $data['description_ar'] ?? ''];
        $data['slug'] = Str::slug($data['name_en']);
        unset($data['name_en'], $data['name_ar'], $data['description_en'], $data['description_ar']);

        return $data;
    }
}
