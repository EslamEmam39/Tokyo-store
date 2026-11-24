<?php

namespace App\Listeners\Newsletter;

use App\Events\Newsletter\ProductAnnouncementRequested;
use App\Jobs\Newsletter\QueueProductEmails;

class QueueProductAnnouncement
{
    public function handle(ProductAnnouncementRequested $event): void
    {
        QueueProductEmails::dispatch($event->productId, $event->campaignId)->afterCommit();
    }
}
