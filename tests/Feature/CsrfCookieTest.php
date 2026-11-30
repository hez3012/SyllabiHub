<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsrfCookieTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_app_uses_its_own_xsrf_cookie_name(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertCookie('SYLLABIHUB_XSRF');
        $response->assertCookieMissing('XSRF-TOKEN');
    }
}
