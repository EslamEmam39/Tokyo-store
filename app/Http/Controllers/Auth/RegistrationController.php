<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistrationRequest;
use App\Jobs\Auth\SendOtp;
use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    public function store(RegistrationRequest $request, OtpService $otp): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $otp): User {
            $user = User::create($request->safe()->only(['name', 'email', 'password']));
            $code = $otp->issue($user, 'verify_email');
            SendOtp::dispatch($user->email, 'verify_email', $code)->afterCommit();

            return $user;
        });

        $request->session()->put('auth.pending_verification', $user->id);

        return redirect('/verify-otp');
    }
}
