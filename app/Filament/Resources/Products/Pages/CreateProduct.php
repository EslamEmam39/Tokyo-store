<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        $data['description'] = ['en' => $data['description_en'] ?? '', 'ar' => $data['description_ar'] ?? ''];
        $data['slug'] = Str::slug($data['name_en']);
        unset($data['name_en'], $data['name_ar'], $data['description_en'], $data['description_ar']);

        return $data;
    }
}
