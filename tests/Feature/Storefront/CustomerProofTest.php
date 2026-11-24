<?php

namespace Tests\Feature\Storefront;

use App\Models\CustomerProof;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_active_proofs_in_order(): void
    {
        CustomerProof::create(['image' => 'proof/later.jpg', 'platform' => 'Instagram', 'sort_order' => 2, 'is_active' => true]);
        CustomerProof::create(['image' => 'proof/first.jpg', 'platform' => 'WhatsApp', 'sort_order' => 1, 'is_active' => true]);
        CustomerProof::create(['image' => 'proof/hidden.jpg', 'platform' => 'Facebook', 'is_active' => false]);
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->has('customerProofs', 2)->where('customerProofs.0.platform', 'WhatsApp')->where('customerProofs.1.platform', 'Instagram'));
    }
}
