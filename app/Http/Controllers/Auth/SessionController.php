<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SignInRequest;
use App\Models\User;
use App\Jobs\Auth\SendOtp;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(SignInRequest $request, OtpService $otp): RedirectResponse
    {
        $user = User::query()->where('email', mb_strtolower(trim($request->string('email')->toString())))->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->email_verified_at) {
            try {
                $code = $otp->issue($user, 'verify_email');
                SendOtp::dispatch($user->email, 'verify_email', $code)->afterCommit();
            } catch (ValidationException) {
            }

            $request->session()->put('auth.pending_verification', $user->id);

            return redirect('/verify-otp');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
