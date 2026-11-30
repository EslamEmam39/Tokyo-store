<?php

namespace App\Filament\Resources\Cities\Pages;

use App\Filament\Resources\Cities\CityResource;
use App\Models\City;
use App\Models\Governorate;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCity extends CreateRecord
{
    protected static string $resource = CityResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): City {
            $governorate = Governorate::whereKey($data['governorate_id'])->lockForUpdate()->firstOrFail();
            $base = rtrim(substr(Str::slug($data['name_en']), 0, 90), '-');
            $code = $base;
            $suffix = 2;

            while ($governorate->cities()->where('code', $code)->exists()) {
                $code = $base.'-'.$suffix++;
            }

            return $governorate->cities()->create([
                'code' => $code,
                'name' => ['en' => $data['name_en'], 'ar' => $data['name_ar']],
                'is_active' => $data['is_active'] ?? false,
            ]);
        });
    }
}
