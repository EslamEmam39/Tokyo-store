<?php

namespace App\Jobs\Auth;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendOtp implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public function __construct(public string $email, public string $purpose, public string $code) {}

    public function handle(): void
    {
        $otp = DB::table('otp_codes')->where('email', $this->email)->where('purpose', $this->purpose)
            ->whereNull('consumed_at')->where('expires_at', '>', now())->orderByDesc('id')->first();

        if (! $otp || ! Hash::check($this->code, $otp->code)) {
            return;
        }

        if (config('mail.default') === 'log') {
            throw new RuntimeException('An email transport other than log is required for verification codes.');
        }

        Mail::raw("Your verification code is {$this->code}. It expires in 10 minutes.", function ($message): void {
            $message->to($this->email)->subject('Your verification code');
        });
    }
}
