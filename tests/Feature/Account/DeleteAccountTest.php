<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_delete_an_account(): void
    {
        $this->delete(route('account.destroy'), ['password' => 'password'])->assertRedirect(route('login'));
    }

    public function test_wrong_password_preserves_account_and_profile(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        $user = User::factory()->create(['password' => 'correct-password']);
        $user->profile()->create(['phone' => '01000000000']);
        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_confirmed_deletion_removes_account_and_related_data_and_signs_out(): void
    {
        config(['session.driver' => 'database', 'session.connection' => null]);
        Storage::fake('public');
        $user = User::factory()->create(['password' => 'correct-password']);
        $other = User::factory()->create();
        Storage::disk('public')->put('avatars/test.jpg', 'photo');
        $user->profile()->create(['avatar' => 'avatars/test.jpg']);
        DB::table('sessions')->insert(['id' => 'other-login', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'old', 'created_at' => now()]);
        DB::table('otp_codes')->insert(['email' => $user->email, 'code' => Hash::make('123456'), 'purpose' => 'verify_email', 'expires_at' => now()->addMinutes(5), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'correct-password', 'user_id' => $other->id])->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $other->id]);
        $this->assertDatabaseMissing('user_profiles', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-login']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('otp_codes', ['email' => $user->email]);
        Storage::disk('public')->assertMissing('avatars/test.jpg');
    }

    public function test_unsupported_session_driver_refuses_deletion(): void
    {
        config(['session.driver' => 'array']);
        $user = User::factory()->create(['password' => 'correct-password']);
        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'correct-password'])->assertServiceUnavailable();
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}
