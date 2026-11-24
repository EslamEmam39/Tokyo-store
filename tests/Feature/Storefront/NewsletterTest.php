<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_subscribe_once_per_email(): void
    {
        $this->from('/')->post('/newsletter', ['email' => 'Test@Example.com'])->assertRedirect('/');
        $this->from('/')->post('/newsletter', ['email' => 'test@example.com'])->assertRedirect('/');

        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'test@example.com']);
    }

    public function test_email_is_required_and_valid(): void
    {
        $this->post('/newsletter', ['email' => 'invalid'])->assertSessionHasErrors('email');
        $this->post('/newsletter', [])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_subscriptions_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/newsletter', ['email' => "test{$i}@example.com"])->assertRedirect();
        }

        $this->post('/newsletter', ['email' => 'last@example.com'])->assertTooManyRequests();
    }
}
