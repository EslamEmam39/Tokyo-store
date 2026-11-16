<?php

namespace Tests\Feature\Authorization;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(EnsureUserIsAdmin::class)->get('/admin-access-test', fn () => 'ok');
    }

    public function test_guest_cannot_access_admin_area(): void
    {
        $this->get('/admin-access-test')->assertForbidden();
    }

    public function test_regular_user_cannot_access_admin_area(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin-access-test')->assertForbidden();
    }

    public function test_unverified_admin_cannot_access_admin_area(): void
    {
        $admin = User::factory()->unverified()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get('/admin-access-test')->assertForbidden();
    }

    public function test_verified_admin_can_access_admin_area(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get('/admin-access-test')->assertOk();
    }
}
