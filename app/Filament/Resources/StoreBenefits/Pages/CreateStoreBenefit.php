<?php

namespace App\Filament\Resources\StoreBenefits\Pages;

use App\Filament\Resources\StoreBenefits\StoreBenefitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStoreBenefit extends CreateRecord
{
    protected static string $resource = StoreBenefitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['text'] = ['en' => $data['text_en'], 'ar' => $data['text_ar']];
        unset($data['text_en'], $data['text_ar']);

        return $data;
    }
}
