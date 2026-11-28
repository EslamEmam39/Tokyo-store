<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']], ['email.required' => __('newsletter.email_invalid'), 'email.string' => __('newsletter.email_invalid'), 'email.email' => __('newsletter.email_invalid'), 'email.max' => __('newsletter.email_invalid')]);
        $email = Str::lower(trim($validated['email']));

        DB::table('newsletter_subscribers')->upsert([[
            'email' => $email, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]], ['email'], ['is_active', 'updated_at']);

        return back();
    }

    public function unsubscribe(int $subscriber): \Illuminate\View\View
    {
        abort_unless(DB::table('newsletter_subscribers')->where('id', $subscriber)->exists(), 404);

        return view('newsletter.unsubscribe');
    }

    public function confirmUnsubscribe(int $subscriber): \Illuminate\View\View
    {
        abort_unless(DB::table('newsletter_subscribers')->where('id', $subscriber)->exists(), 404);
        DB::table('newsletter_subscribers')->where('id', $subscriber)->update(['is_active' => false, 'updated_at' => now()]);

        return view('newsletter.unsubscribed');
    }
}
