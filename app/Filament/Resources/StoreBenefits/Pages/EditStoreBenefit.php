<?php

namespace App\Filament\Resources\StoreBenefits\Pages;

use App\Filament\Resources\StoreBenefits\StoreBenefitResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStoreBenefit extends EditRecord
{
    protected static string $resource = StoreBenefitResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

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
