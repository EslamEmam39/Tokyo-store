<?php

namespace App\Events\Newsletter;

class ProductAnnouncementRequested
{
    public function __construct(public int $productId, public string $campaignId) {}
}
