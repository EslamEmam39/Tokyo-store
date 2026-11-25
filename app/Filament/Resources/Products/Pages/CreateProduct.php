<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use App\Events\Newsletter\ProductAnnouncementRequested;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        if ($this->data['send_newsletter'] ?? false) {
            event(new ProductAnnouncementRequested($this->record->id, (string) Str::uuid()));
            $this->data['send_newsletter'] = false;
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['name'] = ['en' => $data['name_en'], 'ar' => $data['name_ar']];
        $data['description'] = ['en' => $data['description_en'] ?? '', 'ar' => $data['description_ar'] ?? ''];
        $data['details'] = ['en' => $data['details_en'] ?? '', 'ar' => $data['details_ar'] ?? ''];
        $data['slug'] = Str::slug($data['name_en']);
        unset($data['name_en'], $data['name_ar'], $data['description_en'], $data['description_ar'], $data['details_en'], $data['details_ar']);

        return $data;
    }
}
