<?php

namespace Tests\Feature\Catalog;

use App\Enums\UserRole;
use App\Filament\Resources\SizeGuides\Pages\CreateSizeGuide;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SizeGuideResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_guide_and_conversion_rows(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get('/admin/size-guides/create')->assertOk();
        Livewire::test(CreateSizeGuide::class)
            ->fillForm(['name' => 'Mens shoes', 'entries' => [['us' => '8.5', 'uk' => '7.5', 'eu' => '42', 'cm' => '26.5']]])
            ->call('create')->assertHasNoFormErrors();
        $guide = SizeGuide::where('name', 'Mens shoes')->firstOrFail();
        $this->assertDatabaseHas('size_guide_entries', ['size_guide_id' => $guide->id, 'us' => '8.5', 'uk' => '7.5', 'eu' => '42']);
    }

    public function test_non_admin_cannot_access_guide(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/size-guides')->assertForbidden();
    }
}
