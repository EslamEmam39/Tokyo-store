<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_grant_changes_password_and_invalidates_sessions_and_codes(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $user = User::factory()->create(['password' => 'old-password', 'remember_token' => 'old-token']);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => hash('sha256', 'secret'), 'created_at' => now()]);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        DB::table('otp_codes')->insert(['email' => $user->email, 'code' => Hash::make('123456'), 'purpose' => 'verify_email', 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);
        $grant = ['user_id' => $user->id, 'token' => 'secret'];

        $this->withSession(['auth.password_reset' => $grant])->post(route('customer.password.update'), [
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseMissing('otp_codes', ['email' => $user->email]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->withSession(['auth.password_reset' => $grant])->post(route('customer.password.update'), [
            'password' => 'another-password', 'password_confirmation' => 'another-password',
        ])->assertRedirect('/forgot-password');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_invalid_or_expired_grant_and_invalid_confirmation_cannot_change_password(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $user = User::factory()->create(['password' => 'old-password']);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => hash('sha256', 'secret'), 'created_at' => now()->subMinutes(5)]);
        $grant = ['user_id' => $user->id, 'token' => 'secret'];

        $this->withSession(['auth.password_reset' => $grant])->post(route('customer.password.update'), [
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertRedirect('/forgot-password');
        $this->withSession(['auth.password_reset' => $grant])->post(route('customer.password.update'), [
            'password' => 'new-password', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_unsupported_session_driver_does_not_change_password(): void
    {
        config(['session.driver' => 'array']);
        $user = User::factory()->create(['password' => 'old-password']);
        $this->withSession(['auth.password_reset' => ['user_id' => $user->id, 'token' => 'secret']])
            ->post(route('customer.password.update'), ['password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertServiceUnavailable();
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
