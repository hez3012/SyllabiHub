<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LaunchAccessController extends Controller
{
    private const ROLES = ['faculty', 'admin', 'director', 'superadmin'];

    public function __invoke(Request $request): JsonResponse
    {
        $timestamp = (string) $request->header('X-SyllabiHub-Timestamp', '');
        $signature = (string) $request->header('X-SyllabiHub-Signature', '');
        $subject = (string) $request->query('subject', '');
        $role = (string) $request->query('role', '');

        if (! ctype_digit($timestamp) || abs(now()->getTimestamp() - (int) $timestamp) > 300) {
            return response()->json(['active' => false, 'allow' => false], 401);
        }

        $secret = (string) config('services.frrs.revocation_secret');

        if ($secret === '') {
            return response()->json(['active' => false, 'allow' => false], 401);
        }

        $expected = $this->base64Url(
            hash_hmac('sha256', $timestamp.'.'.$subject.'.'.$role, $secret, true)
        );

        if (! hash_equals($expected, $signature)) {
            return response()->json(['active' => false, 'allow' => false], 401);
        }

        // Phase 2 bootstrap: the four mapped roles are allowed. Phase 3 replaces
        // this with the effective permission evaluator (launch.access).
        $allowed = $subject !== '' && in_array($role, self::ROLES, true);

        return response()->json([
            'active' => $allowed,
            'allow' => $allowed,
        ]);
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
