<?php

namespace App\Filament\Resources\CustomerProofs\Pages;

use App\Filament\Resources\CustomerProofs\CustomerProofResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomerProofs extends ListRecords
{
    protected static string $resource = CustomerProofResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
