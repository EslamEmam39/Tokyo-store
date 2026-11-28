<?php

namespace App\Filament\Resources\Governorates\Pages;

use App\Filament\Resources\Governorates\GovernorateResource;
use Filament\Resources\Pages\EditRecord;

class EditGovernorate extends EditRecord
{
    protected static string $resource = GovernorateResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['name_en'] = $this->record->getTranslation('name', 'en', false);
        $data['name_ar'] = $this->record->getTranslation('name', 'ar', false);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        unset($data['name_en'], $data['name_ar']);

        return $data;
    }
}
