<?php

namespace Tests\Feature\Storefront;

use App\Enums\UserRole;
use App\Filament\Resources\CustomerProofs\Pages\CreateCustomerProof;
use App\Models\CustomerProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerProofResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_proof(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateCustomerProof::class)->fillForm(['image' => [UploadedFile::fake()->image('proof.jpg')], 'platform' => 'WhatsApp', 'sort_order' => 2, 'is_active' => true])->call('create')->assertHasNoFormErrors();
        Storage::disk('public')->assertExists(CustomerProof::firstOrFail()->image);
    }

    public function test_regular_user_cannot_access_proofs(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/customer-proofs')->assertForbidden();
    }
}
