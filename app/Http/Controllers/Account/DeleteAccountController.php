<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DeleteAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteAccountController extends Controller
{
    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $sessionConnection = config('session.connection');
        abort_unless(config('session.driver') === 'database' && (! $sessionConnection || $sessionConnection === config('database.default')), 503);

        $avatar = DB::transaction(function () use ($request): ?string {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            if (! Hash::check($request->validated('password'), $user->password)) {
                throw ValidationException::withMessages(['password' => __('account.current_incorrect')]);
            }

            $avatar = $user->profile?->avatar;
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('otp_codes')->where('email', $user->email)->delete();
            $user->delete();

            return $avatar;
        });

        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
