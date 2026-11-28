<?php

namespace Tests\Feature\Auth;

use App\Jobs\Auth\SendOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_a_code_and_verification_signs_in(): void
    {
        Queue::fake();
        $this->post(route('customer.register.store'), [
            'name' => 'Customer', 'email' => 'CUSTOMER@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/verify-otp');

        $user = User::where('email', 'customer@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();
        $job = Queue::pushed(SendOtp::class)->first();
        $this->assertNotNull($job);

        $this->post(route('customer.otp.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('customer.otp.verify'), ['code' => $job->code])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_requires_a_pending_session_and_resend_obeys_cooldown(): void
    {
        Queue::fake();
        $this->post(route('customer.otp.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post(route('customer.otp.resend'))->assertForbidden();

        $this->post(route('customer.register.store'), [
            'name' => 'Customer', 'email' => 'customer@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
        $this->post(route('customer.otp.resend'))->assertSessionHasErrors('code');
        Queue::assertPushed(SendOtp::class, 1);
        $this->travel(61)->seconds();
        $this->post(route('customer.otp.resend'));
        Queue::assertPushed(SendOtp::class, 2);
    }
}
