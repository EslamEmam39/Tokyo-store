<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OtpSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_records_can_store_a_hash_and_track_attempts_and_consumption(): void
    {
        $hash = Hash::make('123456');
        $id = DB::table('otp_codes')->insertGetId([
            'email' => 'user@example.com',
            'code' => $hash,
            'purpose' => 'verify_email',
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otp = DB::table('otp_codes')->find($id);
        $this->assertNotSame('123456', $otp->code);
        $this->assertTrue(Hash::check('123456', $otp->code));
        $this->assertSame(0, $otp->attempts);
        $this->assertNull($otp->consumed_at);

        DB::table('otp_codes')->where('id', $id)->update(['attempts' => 5, 'consumed_at' => now()]);
        $this->assertDatabaseHas('otp_codes', ['id' => $id, 'attempts' => 5]);
        $this->assertNotNull(DB::table('otp_codes')->find($id)->consumed_at);
    }
}
