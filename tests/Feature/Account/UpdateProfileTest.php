<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_a_profile(): void
    {
        $this->post(route('account.profile.update'), ['name' => 'Visitor'])->assertRedirect(route('login'));
        $this->assertDatabaseCount('user_profiles', 0);
    }

    public function test_user_updates_only_their_profile_and_cannot_change_email_or_user_id(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $other->profile()->create(['phone' => '01000000000']);

        $this->actingAs($user)->post(route('account.profile.update'), [
            'name' => 'New Name', 'phone' => '+20 100 123 4567', 'user_id' => $other->id, 'email' => 'changed@example.com',
        ])->assertRedirect(route('account.show'));

        $this->assertSame('New Name', $user->fresh()->name);
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertDatabaseHas('user_profiles', ['user_id' => $user->id, 'phone' => '+20 100 123 4567']);
        $this->assertDatabaseHas('user_profiles', ['user_id' => $other->id, 'phone' => '01000000000']);
    }

    public function test_avatar_can_be_replaced_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('account.profile.update'), [
            'name' => 'Customer', 'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])->assertRedirect(route('account.show'));
        $first = $user->fresh()->profile->avatar;
        Storage::disk('public')->assertExists($first);

        $this->post(route('account.profile.update'), [
            'name' => 'Customer', 'avatar' => UploadedFile::fake()->image('new.png'),
        ])->assertRedirect(route('account.show'));
        $second = $user->fresh()->profile->avatar;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->post(route('account.profile.update'), ['name' => 'Customer', 'remove_avatar' => true])
            ->assertRedirect(route('account.show'));
        Storage::disk('public')->assertMissing($second);
        $this->assertNull($user->fresh()->profile->avatar);
        $this->assertDatabaseCount('user_profiles', 1);
    }

    public function test_invalid_profile_input_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('account.profile.update'), [
            'name' => '', 'phone' => 'invalid', 'avatar' => UploadedFile::fake()->create('file.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors(['name', 'phone', 'avatar']);
        $this->assertDatabaseCount('user_profiles', 0);
    }
}
