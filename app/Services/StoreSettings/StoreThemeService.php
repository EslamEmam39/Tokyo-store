<?php

namespace App\Services\StoreSettings;

use App\Models\StoreSettings\StoreSetting;

class StoreThemeService
{
    public function resolve(?StoreSetting $settings): array
    {
        $theme = $settings?->active_theme;
        $isScheduled = $settings?->theme_starts_at && $settings->theme_starts_at->isFuture()
            || $settings?->theme_ends_at && $settings->theme_ends_at->isPast();

        if (! in_array($theme, ['black-friday', 'white-friday'], true) || $isScheduled) {
            return ['active_theme' => 'default', 'promo_text' => null, 'promo_code' => null, 'ends_at' => null, 'server_now' => now()->toISOString()];
        }

        return [
            'active_theme' => $theme,
            'promo_text' => $settings->theme_promo_text,
            'promo_code' => $settings->theme_promo_code,
            'ends_at' => $settings->theme_ends_at?->toISOString(),
            'server_now' => now()->toISOString(),
        ];
    }
}
