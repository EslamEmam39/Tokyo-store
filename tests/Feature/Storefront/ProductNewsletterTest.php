<?php

namespace Tests\Feature\Storefront;

use App\Enums\UserRole;
use App\Events\Newsletter\ProductAnnouncementRequested;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Jobs\Newsletter\QueueProductEmails;
use App\Jobs\Newsletter\SendProductEmail;
use App\Mail\Newsletter\ProductAnnouncement;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SizeGuide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProductNewsletterTest extends TestCase
{
    use RefreshDatabase;

    private function productData(): array
    {
        $category = Category::create(['name' => ['en' => 'Shoes'], 'slug' => 'shoes', 'is_active' => true]);
        $brand = Brand::create(['name' => ['en' => 'Nike'], 'slug' => 'nike', 'is_active' => true]);
        $guide = SizeGuide::create(['name' => 'Men']);

        return ['name_en' => 'Shoe', 'name_ar' => 'حذاء', 'category_id' => $category->id, 'brand_id' => $brand->id, 'size_guide_id' => $guide->id, 'price_piasters' => 10000, 'is_active' => true];
    }

    public function test_admin_can_choose_to_send_on_create_and_again_on_edit(): void
    {
        Event::fake([ProductAnnouncementRequested::class]);
        $data = $this->productData();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateProduct::class)->fillForm($data + ['send_newsletter' => true])->call('create')->assertHasNoFormErrors();
        Event::assertDispatchedTimes(ProductAnnouncementRequested::class, 1);
        $product = Product::where('slug', 'shoe')->firstOrFail();
        Livewire::test(EditProduct::class, ['record' => $product->id])->call('save')->assertHasNoFormErrors();
        Event::assertDispatchedTimes(ProductAnnouncementRequested::class, 1);
        Livewire::test(EditProduct::class, ['record' => $product->id])->fillForm(['send_newsletter' => true])->call('save')->assertHasNoFormErrors();
        Event::assertDispatchedTimes(ProductAnnouncementRequested::class, 2);
    }

    public function test_sending_is_rejected_for_hidden_product(): void
    {
        Event::fake([ProductAnnouncementRequested::class]);
        $data = $this->productData();
        $data['is_active'] = false;
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Livewire::test(CreateProduct::class)->fillForm($data + ['send_newsletter' => true])->call('create')->assertHasFormErrors(['send_newsletter']);
        Event::assertNotDispatched(ProductAnnouncementRequested::class);
    }

    public function test_jobs_only_send_active_subscribers_once_per_campaign(): void
    {
        $data = $this->productData();
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $data['category_id'], 'brand_id' => $data['brand_id'], 'size_guide_id' => $data['size_guide_id'], 'price_piasters' => 10000, 'is_active' => true]);
        $subscriber = DB::table('newsletter_subscribers')->insertGetId(['email' => 'active@example.com', 'is_active' => true]);
        DB::table('newsletter_subscribers')->insert(['email' => 'inactive@example.com', 'is_active' => false]);
        $campaign = (string) Str::uuid();
        Queue::fake();
        (new QueueProductEmails($product->id, $campaign))->handle();
        Queue::assertPushed(SendProductEmail::class, 1);
        Mail::fake();
        (new SendProductEmail($product->id, $campaign, $subscriber))->handle();
        (new SendProductEmail($product->id, $campaign, $subscriber))->handle();
        Mail::assertSent(ProductAnnouncement::class, 1);
        $this->assertNotNull(DB::table('newsletter_deliveries')->value('sent_at'));
    }

    public function test_signed_unsubscribe_requires_confirmation_and_allows_resubscription(): void
    {
        $subscriber = DB::table('newsletter_subscribers')->insertGetId(['email' => 'test@example.com', 'is_active' => true]);
        $url = URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber]);
        $this->get($url)->assertOk();
        $this->assertDatabaseHas('newsletter_subscribers', ['id' => $subscriber, 'is_active' => true]);
        $this->post($url)->assertOk();
        $this->assertDatabaseHas('newsletter_subscribers', ['id' => $subscriber, 'is_active' => false]);
        $this->get('/newsletter/unsubscribe/'.$subscriber)->assertForbidden();
        $this->post('/newsletter', ['email' => 'test@example.com'])->assertRedirect();
        $this->assertDatabaseHas('newsletter_subscribers', ['id' => $subscriber, 'is_active' => true]);
    }

    public function test_queued_email_is_skipped_when_subscriber_or_product_is_inactive(): void
    {
        $data = $this->productData();
        $product = Product::create(['name' => ['en' => 'Shoe'], 'slug' => 'shoe', 'category_id' => $data['category_id'], 'brand_id' => $data['brand_id'], 'size_guide_id' => $data['size_guide_id'], 'price_piasters' => 10000, 'is_active' => true]);
        $subscriber = DB::table('newsletter_subscribers')->insertGetId(['email' => 'test@example.com', 'is_active' => false]);
        $campaign = (string) Str::uuid();
        DB::table('newsletter_deliveries')->insert(['campaign_id' => $campaign, 'subscriber_id' => $subscriber]);
        Mail::fake();
        (new SendProductEmail($product->id, $campaign, $subscriber))->handle();
        DB::table('newsletter_subscribers')->where('id', $subscriber)->update(['is_active' => true]);
        $product->update(['is_active' => false]);
        (new SendProductEmail($product->id, $campaign, $subscriber))->handle();
        Mail::assertNothingSent();
    }
}
