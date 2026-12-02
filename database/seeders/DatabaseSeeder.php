<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Catalog\CatalogSeeder;
use Database\Seeders\StoreSettings\StoreSettingsSeeder;
use Database\Seeders\StoreSettings\SocialLinksSeeder;
use Database\Seeders\StoreSettings\AnnouncementItemsSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        if (filled(env('ADMIN_EMAIL')) && ! User::where('email', env('ADMIN_EMAIL'))->exists()) {
            User::create([
                'name' => env('ADMIN_NAME'),
                'email' => env('ADMIN_EMAIL'),
                'password' => bcrypt(env('ADMIN_PASSWORD')),
            ]);
        }

        $this->call(CatalogSeeder::class);
        $this->call([StoreSettingsSeeder::class, SocialLinksSeeder::class, AnnouncementItemsSeeder::class]);
    }
}
