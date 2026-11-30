<?php

namespace Tests\Feature;

use Database\Seeders\RbacPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchAccessTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-revocation-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.frrs.revocation_secret' => self::SECRET]);

        $this->seed(RbacPermissionSeeder::class);
    }

    public function test_a_valid_signature_allows_the_four_mapped_roles(): void
    {
        foreach (['faculty', 'admin', 'director', 'superadmin'] as $role) {
            $response = $this->signed($role)->get('/api/syllabihub/launch-access?subject=12&role='.$role);

            $response->assertOk()->assertJson(['active' => true, 'allow' => true]);
        }
    }

    public function test_an_invalid_signature_is_rejected(): void
    {
        $timestamp = (string) now()->timestamp;

        $response = $this->withHeaders([
            'X-SyllabiHub-Timestamp' => $timestamp,
            'X-SyllabiHub-Signature' => 'invalid',
        ])->get('/api/syllabihub/launch-access?subject=12&role=faculty');

        $response->assertStatus(401)->assertJson(['active' => false, 'allow' => false]);
    }

    public function test_an_unknown_role_is_denied(): void
    {
        $response = $this->signed('student')->get('/api/syllabihub/launch-access?subject=12&role=student');

        $response->assertOk()->assertJson(['active' => false, 'allow' => false]);
    }

    private function signed(string $role): static
    {
        $timestamp = (string) now()->timestamp;
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $timestamp.'.12.'.$role, self::SECRET, true)), '+/', '-_'), '=');

        return $this->withHeaders([
            'X-SyllabiHub-Timestamp' => $timestamp,
            'X-SyllabiHub-Signature' => $signature,
        ]);
    }
}
