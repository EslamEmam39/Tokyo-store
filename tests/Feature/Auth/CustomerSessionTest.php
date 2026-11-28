<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_customer_can_sign_in_and_out(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post(route('customer.login.store'), ['email' => strtoupper($user->email), 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('customer.logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_and_unverified_customers_cannot_sign_in(): void
    {
        Queue::fake();
        $verified = User::factory()->create(['password' => 'password']);
        $unverified = User::factory()->unverified()->create(['password' => 'password']);

        $this->post(route('customer.login.store'), ['email' => $verified->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('customer.login.store'), ['email' => $unverified->email, 'password' => 'password'])
            ->assertRedirect('/verify-otp');
        $this->assertGuest();
    }
}
