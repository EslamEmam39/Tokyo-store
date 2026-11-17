<?php

namespace App\Filament\Widgets\Catalog;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Catalog overview';

    protected function getStats(): array
    {
        return [
            Stat::make('Total products', Product::query()->count())->description('All catalog products')->extraAttributes(['class' => 'catalog-stat-card']),
            Stat::make('Visible products', Product::query()->where('is_active', true)->count())->description('Enabled for the store')->extraAttributes(['class' => 'catalog-stat-card']),
            Stat::make('Visible products out of stock', Product::query()->where('is_active', true)->whereDoesntHave('variants', fn ($query) => $query->where('stock', '>', 0))->count())->description('No available variants')->extraAttributes(['class' => 'catalog-stat-card']),
        ];
    }
}
