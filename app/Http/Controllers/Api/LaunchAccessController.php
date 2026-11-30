<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Rbac\PermissionEvaluator;
use App\Support\Rbac\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LaunchAccessController extends Controller
{
    public function __construct(private readonly PermissionEvaluator $permissions) {}

    public function show(Request $request): JsonResponse
    {
        if (! (bool) config('services.frrs.enabled')) {
            return response()->json(['active' => false, 'allow' => false], 404);
        }

        $timestamp = (string) $request->header('X-SyllabiHub-Timestamp', '');
        $signature = (string) $request->header('X-SyllabiHub-Signature', '');
        $subject = (string) $request->query('subject', '');
        $role = (string) $request->query('role', '');
        $secret = (string) config('services.frrs.revocation_secret');

        if ($secret === '' || $subject === '' || ! ctype_digit($subject)
            || ! array_key_exists($role, PermissionRegistry::PROFILES)
            || ! $this->signatureIsValid($timestamp, $subject, $role, $signature, $secret)
        ) {
            return response()->json(['active' => false, 'allow' => false], 401);
        }

        $allow = $this->permissions->allowsFor(
            (string) config('services.frrs.issuer'),
            $subject,
            $role,
            'launch.access'
        );

        return response()->json(['active' => true, 'allow' => $allow]);
    }

    private function signatureIsValid(
        string $timestamp,
        string $subject,
        string $role,
        string $signature,
        string $secret
    ): bool {
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300 || $signature === '') {
            return false;
        }

        $expected = $this->base64Url(hash_hmac(
            'sha256',
            $timestamp.'.'.$subject.'.'.$role,
            $secret,
            true
        ));

        return hash_equals($expected, $signature);
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
