<?php

namespace App\Filament\Resources\Colors\Pages;

use App\Filament\Resources\Colors\ColorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateColor extends CreateRecord
{
    protected static string $resource = ColorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        unset($data['name_en'], $data['name_ar']);

        return $data;
    }
}
