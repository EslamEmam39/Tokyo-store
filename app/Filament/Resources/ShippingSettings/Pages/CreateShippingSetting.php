<?php

namespace App\Filament\Resources\ShippingSettings\Pages;

use App\Filament\Resources\ShippingSettings\ShippingSettingResource;
use App\Models\ShippingSetting;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateShippingSetting extends CreateRecord
{
    protected static string $resource = ShippingSettingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $setting = new ShippingSetting($data);
        $setting->id = 1;
        $setting->save();

        return $setting;
    }
}
