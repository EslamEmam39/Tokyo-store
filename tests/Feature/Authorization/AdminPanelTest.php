<?php

namespace Tests\Feature\Authorization;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_regular_user_and_unverified_admin_cannot_access_panel(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->unverified()->create(['role' => UserRole::Admin]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_verified_admin_can_access_panel(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_admin_can_log_in_and_out(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'password' => 'secure-password-123']);

        $this->get('/admin/login')->assertOk();
        Livewire::test(Login::class)
            ->set('data.email', $admin->email)
            ->set('data.password', 'secure-password-123')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($admin);
        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_regular_user_cannot_log_in_to_panel(): void
    {
        $user = User::factory()->create(['password' => 'secure-password-123']);

        $this->get('/admin/login')->assertOk();
        Livewire::test(Login::class)
            ->set('data.email', $user->email)
            ->set('data.password', 'secure-password-123')
            ->call('authenticate')
            ->assertHasErrors();

        $this->assertGuest();
    }

    public function test_livewire_request_is_forbidden_after_admin_role_is_revoked(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $response = $this->actingAs($admin)->get('/admin')->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $admin->forceFill(['role' => UserRole::User])->save();

        $this->postJson(app(\Livewire\Mechanisms\HandleRequests\HandleRequests::class)->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => new \stdClass,
                'calls' => [],
            ]],
        ], ['X-Livewire' => 'true'])->assertForbidden();
    }
}
