<?php

namespace Tests\Feature\Checkout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_contact_is_validated_and_saved_in_the_session(): void
    {
        $this->get('/checkout?step=shipping')->assertInertia(fn (Assert $page) => $page->where('step', 'contact'));
        $this->from('/checkout')->post('/checkout/contact', ['email' => 'invalid', 'phone' => 'invalid'])->assertSessionHasErrors(['email', 'phone']);
        $this->post('/checkout/contact', ['email' => 'guest@example.com', 'phone' => '01012345678'])
            ->assertRedirect('/checkout?step=shipping')
            ->assertSessionHas('checkout.contact.email', 'guest@example.com');
        $this->get('/checkout')->assertInertia(fn (Assert $page) => $page->where('contact.email', 'guest@example.com')->where('contact.phone', '01012345678'));
        $this->get('/checkout?step=shipping')->assertInertia(fn (Assert $page) => $page->where('step', 'shipping'));
    }

    public function test_account_contact_is_prefilled_and_session_changes_do_not_update_profile(): void
    {
        $user = User::factory()->create(['email' => 'account@example.com']);
        $user->profile()->create(['phone' => '01000000000']);
        $this->actingAs($user)->get('/checkout')->assertInertia(fn (Assert $page) => $page->where('contact.email', 'account@example.com')->where('contact.phone', '01000000000'));
        $this->post('/checkout/contact', ['email' => 'order@example.com', 'phone' => '01111111111'])->assertSessionHasNoErrors();
        $this->get('/checkout')->assertInertia(fn (Assert $page) => $page->where('contact.email', 'order@example.com')->where('contact.phone', '01111111111'));
        $this->assertSame('account@example.com', $user->fresh()->email);
        $this->assertSame('01000000000', $user->profile()->first()->phone);
    }

    public function test_contact_from_another_identity_is_not_reused(): void
    {
        $user = User::factory()->create();
        $this->withSession(['checkout.contact' => ['user_id' => null, 'email' => 'guest@example.com', 'phone' => '01000000000']])
            ->actingAs($user)->get('/checkout')->assertInertia(fn (Assert $page) => $page->where('contact.email', $user->email)->where('contact.phone', ''));
    }
}
