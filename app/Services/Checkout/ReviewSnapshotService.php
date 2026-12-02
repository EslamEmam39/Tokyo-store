<?php

namespace App\Services\Checkout;

class ReviewSnapshotService
{
    public function snapshot(array $items, int $shippingPiasters): array
    {
        $lines = array_map(fn (array $item): array => [
            'id' => $item['id'],
            'quantity' => $item['quantity'],
            'price_piasters' => $item['price_piasters'],
            'available' => $item['available'],
        ], $items);

        usort($lines, fn (array $first, array $second): int => $first['id'] <=> $second['id']);

        return ['items' => $lines, 'shipping_piasters' => $shippingPiasters];
    }

    public function matches(array $snapshot, array $items, int $shippingPiasters): bool
    {
        return $snapshot === $this->snapshot($items, $shippingPiasters);
    }
}
