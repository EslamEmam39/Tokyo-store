<?php

namespace App\Filament\Resources\Colors\Pages;

use App\Filament\Resources\Colors\ColorResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateColor extends CreateRecord
{
    protected static string $resource = ColorResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        $data['code'] = Str::limit(Str::slug($data['name_en']) ?: 'color', 220, '').'-'.Str::lower(Str::random(12));
        unset($data['name_en'], $data['name_ar']);

        return $data;
    }
}
