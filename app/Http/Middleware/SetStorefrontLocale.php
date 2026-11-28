<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetStorefrontLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*', 'livewire/*')) {
            $locale = $request->session()->get('storefront_locale');
            app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'en');
        }

        return $next($request);
    }
}
