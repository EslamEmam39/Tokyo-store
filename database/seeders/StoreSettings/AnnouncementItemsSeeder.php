<?php

namespace Database\Seeders\StoreSettings;

use App\Models\StoreSettings\AnnouncementItem;
use Illuminate\Database\Seeder;

class AnnouncementItemsSeeder extends Seeder
{
    public function run(): void
    {
        if (AnnouncementItem::query()->exists()) {
            return;
        }

        AnnouncementItem::create(['text' => ['en' => 'Welcome to Tokyo Brand Shoes', 'ar' => 'مرحبًا بك في طوكيو براند شوز'], 'is_active' => true, 'sort_order' => 0]);
    }
}
