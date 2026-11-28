<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Jobs\Auth\SendOtp;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OtpResendController extends Controller
{
    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $user = User::find($request->session()->get('auth.pending_verification'));
        abort_unless($user && ! $user->email_verified_at, 403);
        $code = $otp->issue($user, 'verify_email');
        SendOtp::dispatch($user->email, 'verify_email', $code)->afterCommit();

        return back();
    }
}
