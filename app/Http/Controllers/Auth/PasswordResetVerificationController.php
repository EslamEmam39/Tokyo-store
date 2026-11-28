<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PasswordResetVerificationController extends Controller
{
    public function store(VerifyOtpRequest $request, OtpService $otp): RedirectResponse
    {
        $email = $request->session()->get('auth.pending_password_reset');
        $user = is_string($email) ? User::where('email', $email)->first() : null;
        $token = bin2hex(random_bytes(32));

        $verified = $user && DB::transaction(function () use ($user, $otp, $request, $token): bool {
            if (! $otp->verify($user, 'reset_password', $request->string('code')->toString())) {
                return false;
            }

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => hash('sha256', $token), 'created_at' => now()]
            );

            return true;
        });

        if (! $verified) {
            throw ValidationException::withMessages(['code' => 'The verification code is invalid or expired.']);
        }

        $request->session()->forget('auth.pending_password_reset');
        $request->session()->put('auth.password_reset', ['user_id' => $user->id, 'token' => $token]);

        return redirect()->route('customer.password.reset');
    }
}
