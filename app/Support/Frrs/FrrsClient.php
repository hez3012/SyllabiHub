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
     * Roles the linked FRRS account may switch to inside SyllabiHub.
     *
     * @return list<array{role_id: int, role_key: string, label: string, active: bool}>
     */
    public function roles(string $contextId): array
    {
        $response = $this->request()->get($this->baseUrl().'/api/syllabihub/roles', [
            'context_id' => $contextId,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS role listing failed with status '.$response->status().'.');
        }

        $data = $response->json('data');

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * Switch the FRRS session role for this context.
     *
     * @return array{role_id: int, role_key: string}
     */
    public function switchRole(string $contextId, int $roleId): array
    {
        $response = $this->request()->post($this->baseUrl().'/api/syllabihub/switch-role', [
            'context_id' => $contextId,
            'role_id' => $roleId,
        ]);

        if (! $response->successful()) {
            $reason = (string) ($response->json('error') ?? 'switch_failed');

            throw new \RuntimeException('FRRS refused the role switch: '.$reason.'.');
        }

        $data = $response->json('data');

        if (! is_array($data) || ! isset($data['role_key'])) {
            throw new \RuntimeException('FRRS role switch response was not usable.');
        }

        return [
            'role_id' => (int) ($data['role_id'] ?? 0),
            'role_key' => (string) $data['role_key'],
        ];
    }

    /**
     * Read-only FRRS course master template listing (DEC-141).
     *
     * @return list<array<string, mixed>>
     */
    public function courseTemplates(): array
    {
        return array_values(array_filter(
            $this->courseCatalogue()['data'] ?? [],
            static fn ($item): bool => is_array($item)
        ));
    }

    /**
     * The full catalogue payload: retrievable templates plus every course and its
     * offerings (DEC-167).
     *
     * @return array<string, mixed>
     */
    public function courseCatalogue(): array
    {
        $response = $this->request()->get($this->baseUrl().'/api/syllabihub/course-templates');

        if (! $response->successful()) {
            throw new \RuntimeException('FRRS template listing failed with status '.$response->status().'.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new \RuntimeException('FRRS template listing was not a JSON object.');
        }

        return $payload;
    }

    /**
     * Push an authored DOCX to FRRS. FRRS always stores it as a draft.
     *
     * @return array<string, mixed>
     */
    public function pushCourseTemplate(
        string $courseCode,
        int $programId,
        ?int $sectionId,
        string $path,
        string $name,
        ?string $checksum = null,
        ?string $revision = null,
    ): array {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new \RuntimeException('The generated DOCX could not be opened.');
        }

        try {
            $response = $this->downloadRequest()
                ->attach('file', $handle, $name)
                ->post($this->baseUrl().'/api/syllabihub/course-templates', array_filter([
                    'course_code' => $courseCode,
                    'program_id' => $programId,
                    'section_id' => $sectionId,
                    'checksum_sha256' => $checksum,
                    'source_revision' => $revision,
                ]));
        } finally {
            fclose($handle);
        }

        if (! $response->successful()) {
            throw new \RuntimeException(
                'FRRS rejected the template with status '.$response->status().': '.$response->body()
            );
        }

        $payload = $response->json();

        if (! is_array($payload) || ! isset($payload['data'])) {
            throw new \RuntimeException('FRRS returned an unexpected response.');
        }

        return $payload['data'];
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
