<?php

namespace App\Filament\Resources\StoreBenefits\Pages;

use App\Filament\Resources\StoreBenefits\StoreBenefitResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStoreBenefits extends ListRecords
{
    protected static string $resource = StoreBenefitResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
