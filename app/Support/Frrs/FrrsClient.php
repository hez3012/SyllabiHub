<?php

namespace App\Support\Frrs;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class FrrsClient
{
    public function enabled(): bool
    {
        return (bool) config('services.frrs.enabled');
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.frrs.base_url'), '/');
    }

    public function redirectUri(): string
    {
        return (string) config('services.frrs.redirect');
    }

    /**
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code, string $verifier, string $redirectUri): array
    {
        $response = $this->request()->asForm()->post($this->baseUrl().'/api/syllabihub/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => (string) config('services.frrs.client_id'),
            'code_verifier' => $verifier,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS token exchange failed with status '.$response->status().'.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new \RuntimeException('FRRS token response was not a JSON object.');
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function introspect(string $contextId): array
    {
        $response = $this->request()->post($this->baseUrl().'/api/syllabihub/introspect', [
            'context_id' => $contextId,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS introspection failed with status '.$response->status().'.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new \RuntimeException('FRRS introspection response was not a JSON object.');
        }

        return $payload;
    }

    /**
     * Read-only FRRS course master template listing (DEC-141).
     *
     * @return list<array<string, mixed>>
     */
    public function courseTemplates(): array
    {
        $response = $this->request()->get($this->baseUrl().'/api/syllabihub/course-templates');

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS template listing failed with status '.$response->status().'.');
        }

        $payload = $response->json();
        $data = is_array($payload) ? ($payload['data'] ?? null) : null;

        if (! is_array($data)) {
            throw new \RuntimeException('FRRS template listing was not a JSON list.');
        }

        return array_values(array_filter($data, static fn ($item): bool => is_array($item)));
    }

    /**
     * Download the stored FRRS master template bytes for one course.
     *
     * `$syllabusId` selects a finalized `course_syllabi` file (DEC-142).
     */
    public function courseTemplateFile(int $courseId, ?int $syllabusId = null): string
    {
        $url = $this->baseUrl().'/api/syllabihub/course-templates/'.$courseId.'/file';

        if ($syllabusId !== null && $syllabusId > 0) {
            $url .= '?syllabus_id='.$syllabusId;
        }

        $response = $this->downloadRequest()->get($url);

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS template download failed with status '.$response->status().'.');
        }

        return $response->body();
    }

    private function request(): PendingRequest
    {
        return Http::withBasicAuth(
            (string) config('services.frrs.client_id'),
            (string) config('services.frrs.client_secret')
        )
            ->acceptJson()
            ->timeout((int) config('services.frrs.timeout', 10));
    }

    private function downloadRequest(): PendingRequest
    {
        return Http::withBasicAuth(
            (string) config('services.frrs.client_id'),
            (string) config('services.frrs.client_secret')
        )
            ->withHeaders(['Accept' => '*/*'])
            ->timeout((int) config('services.frrs.timeout', 10));
    }
}
