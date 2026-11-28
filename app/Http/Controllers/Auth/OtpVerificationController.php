<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OtpVerificationController extends Controller
{
    public function store(VerifyOtpRequest $request, OtpService $otp): RedirectResponse
    {
        $user = User::find($request->session()->get('auth.pending_verification'));

        if (! $user || $user->email_verified_at) {
            throw ValidationException::withMessages(['code' => 'The verification session has expired.']);
        }

        $verified = DB::transaction(function () use ($user, $request, $otp): bool {
            if (! $otp->verify($user, 'verify_email', $request->string('code')->toString())) {
                return false;
            }

            $user->forceFill(['email_verified_at' => now()])->save();

            return true;
        });

        if (! $verified) {
            throw ValidationException::withMessages(['code' => 'The verification code is invalid or expired.']);
        }

        $request->session()->forget('auth.pending_verification');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
