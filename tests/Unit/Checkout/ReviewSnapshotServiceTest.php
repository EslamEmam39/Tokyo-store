<?php

namespace Tests\Unit\Checkout;

use App\Services\Checkout\ReviewSnapshotService;
use PHPUnit\Framework\TestCase;

class ReviewSnapshotServiceTest extends TestCase
{
    public function test_changes_in_cart_or_shipping_invalidate_review(): void
    {
        $service = new ReviewSnapshotService();
        $items = [
            ['id' => 2, 'quantity' => 1, 'price_piasters' => 20000, 'available' => true],
            ['id' => 1, 'quantity' => 2, 'price_piasters' => 10000, 'available' => true],
        ];
        $snapshot = $service->snapshot($items, 6000);
        $this->assertTrue($service->matches($snapshot, array_reverse($items), 6000));
        $this->assertFalse($service->matches($snapshot, $items, 7000));
        $changed = $items;
        $changed[0]['price_piasters']++;
        $this->assertFalse($service->matches($snapshot, $changed, 6000));
        $changed = $items;
        $changed[0]['quantity']++;
        $this->assertFalse($service->matches($snapshot, $changed, 6000));
        $changed = $items;
        $changed[0]['available'] = false;
        $this->assertFalse($service->matches($snapshot, $changed, 6000));
        $this->assertFalse($service->matches($snapshot, [$items[0]], 6000));
    }
}
