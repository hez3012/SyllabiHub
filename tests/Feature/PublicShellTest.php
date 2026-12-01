<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_shows_the_three_approved_entries(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Login Locally via FRRS');
        $response->assertSee('Login SyllabiHub via FRRS (IDP)');
        $response->assertSee('Public View Access');
        $response->assertSee('/auth/frrs/redirect');
    }

    public function test_the_idp_entry_is_rendered_disabled(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('disabled', false);
    }

    public function test_the_public_catalogue_shell_loads(): void
    {
        $this->get('/public')
            ->assertOk()
            ->assertSee('Published syllabi.');
    }

    public function test_the_modules_shell_requires_an_authenticated_context(): void
    {
        config(['services.frrs.enabled' => true]);

        $this->get('/modules')->assertRedirect('/');
    }

    public function test_the_template_surface_requires_an_authenticated_context(): void
    {
        config(['services.frrs.enabled' => true]);

        $this->get('/templates')->assertRedirect('/');
    }
}
