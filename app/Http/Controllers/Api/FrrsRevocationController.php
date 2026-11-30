<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthContext;
use App\Models\FrrsRevocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class FrrsRevocationController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $eventId = (string) $request->header('X-FRRS-Event-Id', '');
        $timestamp = (string) $request->header('X-FRRS-Timestamp', '');
        $signature = (string) $request->header('X-FRRS-Signature', '');
        $rawBody = $request->getContent();

        if ($eventId === '' || $timestamp === '' || $signature === '') {
            return response('', 401);
        }

        if (! ctype_digit($timestamp) || abs(now()->getTimestamp() - (int) $timestamp) > 300) {
            return response('', 401);
        }

        $secret = (string) config('services.frrs.revocation_secret');

        if ($secret === '') {
            return response('', 401);
        }

        $expected = $this->base64Url(
            hash_hmac('sha256', $timestamp.'.'.$eventId.'.'.$rawBody, $secret, true)
        );

        if (! hash_equals($expected, $signature)) {
            return response('', 401);
        }

        if (FrrsRevocation::where('event_id', $eventId)->exists()) {
            return response('', 204);
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response('', 401);
        }

        $contextId = (string) ($payload['context_id'] ?? '');
        $reason = (string) ($payload['reason'] ?? 'revoked');

        if ($contextId === '') {
            return response('', 401);
        }

        DB::transaction(function () use ($eventId, $contextId, $reason): void {
            FrrsRevocation::create([
                'event_id' => $eventId,
                'context_id' => $contextId,
                'reason' => $reason,
                'received_at' => now(),
            ]);

            AuthContext::where('context_id', $contextId)->update([
                'status' => AuthContext::STATUS_REVOKED,
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]);
        });

        return response('', 204);
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
