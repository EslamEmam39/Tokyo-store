<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_password(): void
    {
        $this->get(route('account.settings'))->assertRedirect(route('login'));
        $this->post(route('account.password.update'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_customer_can_open_settings(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create())->get(route('account.settings'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('account/Overview')->where('section', 'settings'));
    }

    public function test_changing_password_invalidates_other_sessions_and_reset_codes(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $user = User::factory()->create(['password' => 'old-password', 'remember_token' => 'previous-token']);
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp],
            ['id' => 'other-session', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'old', 'created_at' => now()]);
        DB::table('otp_codes')->insert(['email' => $user->email, 'code' => Hash::make('123456'), 'purpose' => 'reset_password', 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->post(route('account.password.update'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect('/account/settings');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertNotSame('previous-token', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('otp_codes', ['email' => $user->email]);
    }

    public function test_wrong_current_password_or_invalid_confirmation_is_rejected(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user)->post(route('account.password.update'), ['current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasErrors('current_password');
        $this->post(route('account.password.update'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_unsupported_session_driver_cannot_change_password(): void
    {
        config(['session.driver' => 'array']);
        $user = User::factory()->create(['password' => 'old-password']);
        $this->actingAs($user)->post(route('account.password.update'), ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertServiceUnavailable();
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
