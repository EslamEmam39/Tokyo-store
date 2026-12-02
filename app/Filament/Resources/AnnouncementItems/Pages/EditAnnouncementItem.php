<?php

namespace App\Filament\Resources\AnnouncementItems\Pages;

use App\Filament\Resources\AnnouncementItems\AnnouncementItemResource;
use Filament\Resources\Pages\EditRecord;

class EditAnnouncementItem extends EditRecord
{
    protected static string $resource = AnnouncementItemResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['text_en'] = $this->record->getTranslation('text', 'en', false);
        $data['text_ar'] = $this->record->getTranslation('text', 'ar', false);
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['text'] = ['en' => $data['text_en'], 'ar' => $data['text_ar']];
        unset($data['text_en'], $data['text_ar']);
        return $data;
    }
}
