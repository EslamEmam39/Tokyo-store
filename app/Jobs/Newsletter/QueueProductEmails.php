<?php

namespace App\Jobs\Newsletter;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class QueueProductEmails implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $productId, public string $campaignId) {}

    public function handle(): void
    {
        DB::table('newsletter_subscribers')->where('is_active', true)->orderBy('id')->chunkById(200, function ($subscribers): void {
            foreach ($subscribers as $subscriber) {
                DB::table('newsletter_deliveries')->insertOrIgnore([
                    'campaign_id' => $this->campaignId,
                    'subscriber_id' => $subscriber->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                SendProductEmail::dispatch($this->productId, $this->campaignId, $subscriber->id);
            }
        });
    }
}
