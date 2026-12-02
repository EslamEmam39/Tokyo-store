<?php

namespace App\Filament\Resources\AnnouncementItems\Pages;

use App\Filament\Resources\AnnouncementItems\AnnouncementItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnnouncementItems extends ListRecords
{
    protected static string $resource = AnnouncementItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
