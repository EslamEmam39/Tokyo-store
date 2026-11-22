<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_code_is_hashed_and_can_only_be_used_once_for_its_purpose(): void
    {
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, 'verify_email');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Hash::check($code, DB::table('otp_codes')->value('code')));
        $this->assertFalse($service->verify($user, 'reset_password', $code));
        $this->assertTrue($service->verify($user, 'verify_email', $code));
        $this->assertFalse($service->verify($user, 'verify_email', $code));
    }

    public function test_five_failed_attempts_invalidate_the_code(): void
    {
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $code = $service->issue($user, 'verify_email');
        $wrong = $code === '111111' ? '222222' : '111111';

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($service->verify($user, 'verify_email', $wrong));
        }

        $this->assertFalse($service->verify($user, 'verify_email', $code));
        $this->assertSame(5, DB::table('otp_codes')->value('attempts'));
        $this->assertNotNull(DB::table('otp_codes')->value('consumed_at'));
    }

    public function test_resend_cooldown_expiry_and_code_expiration(): void
    {
        $user = User::factory()->create();
        $service = app(OtpService::class);
        $service->issue($user, 'verify_email');

        try {
            $service->issue($user, 'verify_email');
            $this->fail('Resend should be rate limited.');
        } catch (ValidationException) {
            $this->assertSame(1, DB::table('otp_codes')->count());
        }

        $this->travel(61)->seconds();
        $newCode = $service->issue($user, 'verify_email');
        $this->assertSame(1, DB::table('otp_codes')->whereNotNull('consumed_at')->count());
        $this->assertTrue($service->verify($user, 'verify_email', $newCode));

        $this->travel(61)->seconds();
        $expiringCode = $service->issue($user, 'reset_password');
        $this->travel(10)->minutes();
        $this->assertFalse($service->verify($user, 'reset_password', $expiringCode));
    }
}
