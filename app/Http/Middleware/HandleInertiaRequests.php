<?php

namespace App\Http\Middleware;

use App\Models\Brand;
use App\Models\Category;
use App\Services\Cart\CartService;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'flash' => ['status' => fn () => $request->session()->get('status')],
            'cartItems' => fn (): array => app(CartService::class)->items($request),
            'wishlistIds' => fn (): array => app(WishlistService::class)->ids($request),
            'navigation' => fn (): array => [
                'categories' => Category::where('is_active', true)->orderBy('id')->get()->map(fn ($item) => ['name' => $item->getTranslation('name', app()->getLocale()), 'slug' => $item->slug]),
                'brands' => Brand::where('is_active', true)->orderBy('id')->get()->map(fn ($item) => ['name' => $item->getTranslation('name', app()->getLocale()), 'slug' => $item->slug]),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
        ];
    }
}
