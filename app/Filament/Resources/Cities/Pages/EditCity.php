<?php

namespace App\Filament\Resources\Cities\Pages;

use App\Filament\Resources\Cities\CityResource;
use Filament\Resources\Pages\EditRecord;

class EditCity extends EditRecord
{
    protected static string $resource = CityResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['name_en'] = $this->record->getTranslation('name', 'en', false);
        $data['name_ar'] = $this->record->getTranslation('name', 'ar', false);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        unset($data['name_en'], $data['name_ar'], $data['governorate_id']);

        return $data;
    }
}
