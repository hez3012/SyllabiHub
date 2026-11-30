<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\SyllabiHubRequestForgery;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sequence 03 contract 5.15 (`D-42`, `OPEN-029`, `TEST-129`).
 *
 * FRRS and SyllabiHub share the `localhost` cookie host, so SyllabiHub must own
 * a distinct CSRF cookie name while keeping framework CSRF verification.
 */
class CsrfCookieIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_issues_an_app_owned_csrf_cookie_instead_of_the_shared_default(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertCookie(SyllabiHubRequestForgery::COOKIE_NAME);
        $response->assertCookieMissing('XSRF-TOKEN');

        $cookie = $response->getCookie(SyllabiHubRequestForgery::COOKIE_NAME);

        $this->assertNotNull($cookie);
        $this->assertNull($cookie->getDomain());
        $this->assertSame('/', $cookie->getPath());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertFalse($cookie->isSecure());
        $this->assertFalse($cookie->isHttpOnly());
    }

    public function test_the_app_owned_csrf_cookie_uses_the_session_token(): void
    {
        $this->get('/');

        $response = $this->get('/');

        $token = $response->getCookie(SyllabiHubRequestForgery::COOKIE_NAME)?->getValue();

        $this->assertIsString($token);
        $this->assertNotSame('', $token);
        $this->assertSame(session()->token(), $token);
    }

    public function test_the_web_group_uses_the_syllabihub_csrf_middleware(): void
    {
        $web = $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->getMiddlewareGroups()['web'];

        $this->assertContains(SyllabiHubRequestForgery::class, $web);
        $this->assertNotContains(PreventRequestForgery::class, $web);
    }

    public function test_the_csrf_cookie_name_is_not_the_framework_default(): void
    {
        $this->assertSame('SYLLABIHUB_XSRF', SyllabiHubRequestForgery::COOKIE_NAME);
        $this->assertNotSame('XSRF-TOKEN', SyllabiHubRequestForgery::COOKIE_NAME);
    }
}
