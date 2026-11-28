<?php

namespace Tests\Feature\Auth;

use App\Jobs\Auth\SendOtp;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_and_unknown_emails_receive_the_same_response(): void
    {
        Queue::fake();
        $user = User::factory()->create(['email' => 'customer@example.com']);

        $existing = $this->post(route('customer.password.email'), ['email' => strtoupper($user->email)]);
        $existing->assertRedirect('/forgot-password/verify');
        $message = session('status');
        Queue::assertPushed(SendOtp::class, fn (SendOtp $job) => $job->email === $user->email && $job->purpose === 'reset_password');

        $unknown = $this->post(route('customer.password.email'), ['email' => 'missing@example.com']);
        $unknown->assertRedirect('/forgot-password/verify')->assertSessionHas('status', $message);
        Queue::assertPushed(SendOtp::class, 1);
        $this->assertGuest();
    }

    public function test_repeated_requests_during_cooldown_do_not_reveal_account_existence(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->post(route('customer.password.email'), ['email' => $user->email]);
        $this->post(route('customer.password.email'), ['email' => $user->email])
            ->assertRedirect('/forgot-password/verify')->assertSessionHas('status');
        Queue::assertPushed(SendOtp::class, 1);
    }

    public function test_valid_reset_code_grants_temporary_access_and_cannot_be_reused(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->get(route('customer.password.reset'))->assertRedirect('/forgot-password');
        $this->post(route('customer.password.email'), ['email' => $user->email]);
        $code = Queue::pushed(SendOtp::class)->first()->code;

        $this->post(route('customer.password.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->get(route('customer.password.reset'))->assertRedirect('/forgot-password');
        $this->post(route('customer.password.verify'), ['code' => $code])->assertRedirect(route('customer.password.reset'));
        $version = app(HandleInertiaRequests::class)->version(request()) ?? '';
        $this->get(route('customer.password.reset'), ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
            ->assertOk()->assertJsonPath('component', 'auth/SetNewPassword');
        $this->assertGuest();

        $this->travel(5)->minutes();
        $this->get(route('customer.password.reset'))->assertRedirect('/forgot-password');
        $this->post(route('customer.password.verify'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_expired_code_does_not_grant_reset_access(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->post(route('customer.password.email'), ['email' => $user->email]);
        $code = Queue::pushed(SendOtp::class)->first()->code;
        $this->travel(10)->minutes();
        $this->post(route('customer.password.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->get(route('customer.password.reset'))->assertRedirect('/forgot-password');
    }
}
