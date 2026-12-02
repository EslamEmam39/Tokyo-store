<?php

namespace App\Http\Middleware;

use App\Models\Brand;
use App\Models\Category;
use App\Services\Cart\CartService;
use App\Services\Wishlist\WishlistService;
use App\Services\StoreSettings\StoreThemeService;
use App\Models\StoreSettings\StoreSetting;
use App\Models\StoreSettings\SocialLink;
use App\Models\StoreSettings\AnnouncementItem;
use Illuminate\Support\Facades\Storage;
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
            'storeTheme' => fn (): array => app(StoreThemeService::class)->resolve(StoreSetting::find(1)),
            'storeSettings' => function (): array {
                $settings = StoreSetting::find(1);
                $locale = app()->getLocale();
                $announcements = AnnouncementItem::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
                return [
                    'name' => $settings?->getTranslation('name', $locale) ?? 'TOKYO',
                    'tagline' => $settings?->getTranslation('tagline', $locale) ?? 'BRAND SHOES',
                    'announcements' => $announcements->map(fn (AnnouncementItem $item): array => [
                        'id' => $item->id,
                        'text' => $item->getTranslation('text', $locale),
                        'icon' => $item->icon,
                        'url' => $item->url,
                        'copy_code' => $item->copy_code,
                    ])->all(),
                    'footer_description' => $settings?->getTranslation('footer_description', $locale) ?? '',
                    'logo_url' => $settings?->logo ? Storage::disk('public')->url($settings->logo) : null,
                    'favicon_url' => $settings?->favicon ? Storage::disk('public')->url($settings->favicon) : null,
                    'email' => $settings?->contact_email,
                    'phone' => $settings?->contact_phone,
                    'whatsapp' => $settings?->whatsapp_phone,
                    'social_links' => SocialLink::where('is_active', true)->whereNotNull('url')->orderBy('sort_order')->orderBy('id')->get(['platform', 'url'])->toArray(),
                ];
            },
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
