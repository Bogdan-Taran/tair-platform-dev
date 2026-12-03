<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_limits_repeated_requests_until_the_window_expires(): void
    {
        $this->freezeTime();

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->postJson('/register')->assertUnprocessable();
        }

        $this->postJson('/register')->assertTooManyRequests()->assertHeader('Retry-After', '60');
        $this->assertDatabaseCount('users', 0);

        $this->travel(61)->seconds();
        $this->postJson('/register')->assertUnprocessable();
    }

    public function test_site_limit_is_shared_across_web_routes_for_the_same_address(): void
    {
        $this->freezeTime();

        for ($attempt = 0; $attempt < 120; $attempt++) {
            $this->get('/health')->assertOk();
        }

        $this->get('/login')->assertTooManyRequests()->assertHeader('Retry-After', '60');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/login')->assertOk();
    }
}
