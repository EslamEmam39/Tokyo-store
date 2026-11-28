<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Jobs\Auth\SendOtp;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    public function store(ForgotPasswordRequest $request, OtpService $otp): RedirectResponse
    {
        $email = $request->validated('email');
        $user = User::where('email', $email)->first();

        if ($user) {
            try {
                $code = $otp->issue($user, 'reset_password');
                SendOtp::dispatch($user->email, 'reset_password', $code)->afterCommit();
            } catch (ValidationException) {
            }
        }

        $request->session()->forget('auth.password_reset');
        $request->session()->put('auth.pending_password_reset', $email);

        return redirect('/forgot-password/verify')->with('status', 'If an account exists for this email, a verification code has been sent.');
    }
}
