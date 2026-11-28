<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $sessionConnection = config('session.connection');
        abort_unless(config('session.driver') === 'database' && (! $sessionConnection || $sessionConnection === config('database.default')), 503);

        DB::transaction(function () use ($request): void {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($request->validated('current_password'), $user->password)) {
                throw ValidationException::withMessages(['current_password' => __('account.current_incorrect')]);
            }

            $user->forceFill(['password' => $request->validated('password'), 'remember_token' => Str::random(60)])->save();
            DB::table(config('session.table'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('otp_codes')->where('email', $user->email)->delete();
        });

        $request->session()->regenerate();

        return redirect('/account/settings')->with('status', 'password_updated');
    }
}
