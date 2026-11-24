<?php

namespace App\Filament\Resources\CustomerProofs\Pages;

use App\Filament\Resources\CustomerProofs\CustomerProofResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomerProof extends EditRecord
{
    protected static string $resource = CustomerProofResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
