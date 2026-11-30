<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthContext;
use App\Models\FrrsRevocation;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Signed revocation receiver for the approved FRRS outbox (contract 5.12).
 *
 * The signature is checked against the exact received body bytes. A 204 is
 * returned only after the event id has been durably recorded; replays are
 * idempotent because `event_id` is unique.
 */
final class FrrsRevocationController extends Controller
{
    public function store(Request $request): JsonResponse|Response
    {
        $rawBody = $request->getContent();
        $eventId = $request->header('X-FRRS-Event-Id');
        $timestamp = $request->header('X-FRRS-Timestamp');
        $signature = $request->header('X-FRRS-Signature');

        if (! $this->signatureIsValid($rawBody, $eventId, $timestamp, $signature)) {
            return $this->unauthorized('invalid_signature');
        }

        $event = $this->decodeEvent($rawBody);

        if ($event === null) {
            Log::warning('FRRS revocation rejected', ['reason' => 'invalid_event']);

            return response()->json(['error' => 'invalid_event'], 400);
        }

        try {
            DB::transaction(function () use ($eventId, $event): void {
                if (FrrsRevocation::query()->where('event_id', $eventId)->exists()) {
                    return;
                }

                FrrsRevocation::create([
                    'event_id' => $eventId,
                    'context_id' => $event['context_id'],
                    'reason' => $event['reason'],
                    'received_at' => now(),
                ]);

                AuthContext::query()
                    ->where('context_id', $event['context_id'])
                    ->whereNull('revoked_at')
                    ->update([
                        'status' => AuthContext::STATUS_REVOKED,
                        'revoked_at' => now(),
                        'revoked_reason' => $event['reason'],
                    ]);
            });
        } catch (QueryException) {
            // A concurrent duplicate may lose the unique-key race; that is a
            // successful idempotent delivery, not a persistence failure.
            if (! FrrsRevocation::query()->where('event_id', $eventId)->exists()) {
                Log::warning('FRRS revocation persistence failed', ['reason' => 'database_error']);

                return response()->json(['error' => 'persistence_failed'], 500);
            }
        }

        return response()->noContent();
    }

    private function signatureIsValid(
        string $rawBody,
        ?string $eventId,
        ?string $timestamp,
        ?string $signature
    ): bool {
        $secret = (string) config('services.frrs.revocation_secret');

        if ($secret === '' || $eventId === null || $timestamp === null || $signature === null) {
            return false;
        }

        if ($eventId === '' || strlen($eventId) > 64) {
            return false;
        }

        if (! ctype_digit($timestamp) || strlen($timestamp) > 20) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        if (strlen($signature) !== 43 || preg_match('/^[A-Za-z0-9_-]{43}$/D', $signature) !== 1) {
            return false;
        }

        $signingString = $timestamp.'.'.$eventId.'.'.$rawBody;
        $expected = rtrim(strtr(
            base64_encode(hash_hmac('sha256', $signingString, $secret, true)),
            '+/',
            '-_'
        ), '=');

        return hash_equals($expected, $signature);
    }

    /** @return array{context_id:string,reason:string,occurred_at:string}|null */
    private function decodeEvent(string $rawBody): ?array
    {
        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload) || array_is_list($payload)) {
            return null;
        }

        foreach (['context_id', 'reason', 'occurred_at'] as $field) {
            if (! isset($payload[$field]) || ! is_string($payload[$field])) {
                return null;
            }

            if (trim($payload[$field]) === '' || strlen($payload[$field]) > 64) {
                return null;
            }
        }

        if (strtotime($payload['occurred_at']) === false) {
            return null;
        }

        return [
            'context_id' => $payload['context_id'],
            'reason' => $payload['reason'],
            'occurred_at' => $payload['occurred_at'],
        ];
    }

    private function unauthorized(string $reason): JsonResponse
    {
        Log::warning('FRRS revocation rejected', ['reason' => $reason]);

        return response()->json(['error' => 'unauthorized'], 401);
    }
}
