<?php

namespace App\Filament\Resources\StoreSettings\Pages;

use App\Filament\Resources\StoreSettings\StoreSettingResource;
use Filament\Resources\Pages\EditRecord;

class EditStoreSetting extends EditRecord
{
    protected static string $resource = StoreSettingResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['name', 'tagline', 'footer_description'] as $field) {
            foreach (['en', 'ar'] as $locale) {
                $data[$field.'_'.$locale] = $this->record->getTranslation($field, $locale, false);
            }
        }
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (['name', 'tagline', 'footer_description'] as $field) {
            $data[$field] = ['en' => $data[$field.'_en'], 'ar' => $data[$field.'_ar']];
            unset($data[$field.'_en'], $data[$field.'_ar']);
        }
        return $data;
    }
}
