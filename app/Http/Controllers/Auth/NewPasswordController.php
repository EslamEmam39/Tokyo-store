<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NewPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function store(NewPasswordRequest $request): RedirectResponse
    {
        $grant = $request->session()->get('auth.password_reset');
        if (! is_array($grant) || ! isset($grant['user_id'], $grant['token']) || ! is_string($grant['token'])) {
            return redirect('/forgot-password');
        }

        $sessionConnection = config('session.connection');
        abort_unless(config('session.driver') === 'database' && (! $sessionConnection || $sessionConnection === config('database.default')), 503);

        $changed = DB::transaction(function () use ($grant, $request): bool {
            $user = User::whereKey($grant['user_id'])->lockForUpdate()->first();
            if (! $user) {
                return false;
            }

            $deleted = DB::table('password_reset_tokens')->where('email', $user->email)
                ->where('token', hash('sha256', $grant['token']))
                ->where('created_at', '>', now()->subMinutes(5))->delete();

            if ($deleted !== 1) {
                return false;
            }

            $user->forceFill(['password' => $request->validated('password'), 'remember_token' => Str::random(60)])->save();
            DB::table('otp_codes')->where('email', $user->email)->delete();
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();

            return true;
        });

        $request->session()->forget(['auth.password_reset', 'auth.pending_password_reset']);

        if (! $changed) {
            return redirect('/forgot-password');
        }

        $request->session()->regenerate();

        return redirect('/login')->with('status', 'Your password has been changed. Please sign in.');
    }

    public function show(Request $request): Response|RedirectResponse
    {
        $grant = $request->session()->get('auth.password_reset');
        $user = is_array($grant) && isset($grant['user_id'], $grant['token']) && is_string($grant['token'])
            ? User::find($grant['user_id']) : null;

        $valid = $user && DB::table('password_reset_tokens')->where('email', $user->email)
            ->where('token', hash('sha256', $grant['token']))
            ->where('created_at', '>', now()->subMinutes(5))->exists();

        if (! $valid) {
            $request->session()->forget('auth.password_reset');

            return redirect('/forgot-password');
        }

        return Inertia::render('auth/SetNewPassword');
    }
}
