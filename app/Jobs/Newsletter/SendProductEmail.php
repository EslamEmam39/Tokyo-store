<?php

namespace App\Jobs\Newsletter;

use App\Mail\Newsletter\ProductAnnouncement;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendProductEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $productId, public string $campaignId, public int $subscriberId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $delivery = DB::table('newsletter_deliveries')->where('campaign_id', $this->campaignId)->where('subscriber_id', $this->subscriberId)->lockForUpdate()->first();
            $subscriber = DB::table('newsletter_subscribers')->where('id', $this->subscriberId)->first();
            $product = Product::with(['brand', 'category', 'images'])->find($this->productId);

            if (! $delivery || $delivery->sent_at || ! $subscriber?->is_active || ! $product?->is_active || ! $product->brand?->is_active || ! $product->category?->is_active) {
                return;
            }

            Mail::to($subscriber->email)->send(new ProductAnnouncement($product, $subscriber->id));
            DB::table('newsletter_deliveries')->where('id', $delivery->id)->update(['sent_at' => now(), 'updated_at' => now()]);
        });
    }
}
