<?php

namespace Tests\Feature\Authorization;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_default_to_the_user_role(): void
    {
        $this->assertSame(UserRole::User, User::factory()->create()->fresh()->role);
    }

    public function test_seeder_creates_verified_admin_without_overwriting_existing_account(): void
    {
        config(['admin' => ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secure-password-123']]);
        $this->seed(AdminSeeder::class);
        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('secure-password-123', $admin->password));
        config(['admin.password' => 'different-password-123']);
        $this->seed(AdminSeeder::class);
        $this->assertTrue(Hash::check('secure-password-123', $admin->fresh()->password));
        $this->assertSame(1, User::query()->count());
    }
}
