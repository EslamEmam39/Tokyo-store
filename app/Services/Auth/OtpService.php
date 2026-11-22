<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function issue(User $user, string $purpose): string
    {
        $this->validatePurpose($purpose);

        return DB::transaction(function () use ($user, $purpose): string {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $latest = DB::table('otp_codes')->where('email', $user->email)->where('purpose', $purpose)->orderByDesc('id')->first();

            if ($latest && now()->lessThan(\Illuminate\Support\Carbon::parse($latest->created_at)->addSeconds(60))) {
                throw ValidationException::withMessages(['code' => 'Please wait before requesting another code.']);
            }

            DB::table('otp_codes')->where('email', $user->email)->where('purpose', $purpose)->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);
            $code = (string) random_int(100000, 999999);
            DB::table('otp_codes')->insert([
                'email' => $user->email,
                'code' => Hash::make($code),
                'purpose' => $purpose,
                'expires_at' => now()->addMinutes(10),
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $code;
        });
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $this->validatePurpose($purpose);

        return DB::transaction(function () use ($user, $purpose, $code): bool {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $otp = DB::table('otp_codes')->where('email', $user->email)->where('purpose', $purpose)->whereNull('consumed_at')->orderByDesc('id')->first();

            if (! $otp || now()->greaterThanOrEqualTo(\Illuminate\Support\Carbon::parse($otp->expires_at)) || $otp->attempts >= 5) {
                return false;
            }

            if (! Hash::check($code, $otp->code)) {
                $attempts = $otp->attempts + 1;
                DB::table('otp_codes')->where('id', $otp->id)->update(['attempts' => $attempts, 'consumed_at' => $attempts >= 5 ? now() : null, 'updated_at' => now()]);

                return false;
            }

            DB::table('otp_codes')->where('id', $otp->id)->update(['consumed_at' => now(), 'updated_at' => now()]);

            return true;
        });
    }

    private function validatePurpose(string $purpose): void
    {
        if (! in_array($purpose, ['verify_email', 'reset_password'], true)) {
            throw new \InvalidArgumentException('Invalid OTP purpose.');
        }
    }
}
