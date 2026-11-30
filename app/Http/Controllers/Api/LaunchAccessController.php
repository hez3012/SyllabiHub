<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LaunchAccessController extends Controller
{
    private const ROLES = ['faculty', 'admin', 'director', 'superadmin'];

    public function __construct(private readonly PermissionEvaluator $permissions) {}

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

        // Phase 3: the effective launch.access checklist governs the launcher.
        $allowed = $subject !== ''
            && in_array($role, self::ROLES, true)
            && $this->permissions->allows([
                'issuer' => (string) config('services.frrs.issuer'),
                'subject' => $subject,
                'role_key' => $role,
            ], 'launch.access');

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
