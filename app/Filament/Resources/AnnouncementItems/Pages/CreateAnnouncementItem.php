<?php

namespace App\Filament\Resources\AnnouncementItems\Pages;

use App\Filament\Resources\AnnouncementItems\AnnouncementItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAnnouncementItem extends CreateRecord
{
    protected static string $resource = AnnouncementItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['text'] = ['en' => $data['text_en'], 'ar' => $data['text_ar']];
        unset($data['text_en'], $data['text_ar']);
        return $data;
    }
}
