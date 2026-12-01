<?php

namespace App\Support\Configuration;

use App\Models\SystemSetting;
use App\Support\Audit\AuditService;

/**
 * Allow-listed configuration (FoR Module 1, Phase 11C).
 *
 * Only presentation text is editable here. Secrets are never read into the view
 * and are reported as "Configured" or "Missing" only.
 */
final class ConfigurationService
{
    public const PUBLIC_INTRO = 'general.public_intro';

    public const SUPPORT_CONTACT = 'general.support_contact';

    public const WORKSPACE_INTRO = 'general.workspace_intro';

    /** @var array<string, string>|null */
    private ?array $values = null;

    public const DEFAULTS = [
        self::PUBLIC_INTRO => 'Read course syllabi approved by the Director. Only versions cleared for public release appear here.',
        self::SUPPORT_CONTACT => 'syllabihub@pup.edu.ph',
        self::WORKSPACE_INTRO => 'Start from the finalized course template, keep working revisions, and send a saved version to the Director for approval.',
    ];

    /**
     * @return array{public_intro: string, support_contact: string, workspace_intro: string}
     */
    public function values(): array
    {
        $values = $this->load();

        return [
            'public_intro' => $values[self::PUBLIC_INTRO] ?? self::DEFAULTS[self::PUBLIC_INTRO],
            'support_contact' => $values[self::SUPPORT_CONTACT] ?? self::DEFAULTS[self::SUPPORT_CONTACT],
            'workspace_intro' => $values[self::WORKSPACE_INTRO] ?? self::DEFAULTS[self::WORKSPACE_INTRO],
        ];
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     * @param  array{public_intro: string, support_contact: string, workspace_intro: string}  $values
     */
    public function update(array $actor, array $values): void
    {
        foreach ([
            self::PUBLIC_INTRO => $values['public_intro'],
            self::SUPPORT_CONTACT => $values['support_contact'],
            self::WORKSPACE_INTRO => $values['workspace_intro'],
        ] as $key => $value) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => ['text' => trim($value)],
                    'updated_by_subject' => (string) $actor['subject'],
                    'updated_by_role' => (string) $actor['role_key'],
                ],
            );
        }

        $this->values = null;

        AuditService::record(
            'SYSTEM_CONFIG_UPDATED',
            'Update the allow-listed SyllabiHub text settings',
            $actor,
            ['keys' => [self::PUBLIC_INTRO, self::SUPPORT_CONTACT, self::WORKSPACE_INTRO]],
            resourceType: 'system_setting',
        );
    }

    /**
     * Read-only facts for the status panel. Never includes a secret value.
     *
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public function status(): array
    {
        $storageRoot = storage_path('app/private');

        return [
            ['Environment', (string) app()->environment(), 'Where SyllabiHub is running'],
            ['Timezone', (string) config('app.timezone'), 'Used for every displayed timestamp'],
            ['Debug mode', config('app.debug') ? 'On' : 'Off', 'Off is expected outside development'],
            ['PHP', PHP_VERSION, 'Runtime version'],
            ['Laravel', app()->version(), 'Framework version'],
            ['Database', (string) config('database.connections.'.config('database.default').'.database'), 'Connection: '.config('database.default')],
            ['Storage', is_dir($storageRoot) && is_writable($storageRoot) ? 'Writable' : 'Check permissions', 'Private workspace files'],
            ['Mail transport', (string) config('mail.default'), 'Local development uses the log transport'],
            ['FRRS integration', config('services.frrs.enabled') ? 'Enabled' : 'Disabled', (string) config('services.frrs.base_url')],
            ['FRRS client secret', filled(config('services.frrs.client_secret')) ? 'Configured' : 'Missing', 'Value is never displayed'],
            ['SyllabiHub issuer', (string) config('services.syllabihub.issuer'), 'Must match the FRRS configuration'],
            ['App URL', (string) config('app.url'), 'Publicly reachable address'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function load(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $this->values = SystemSetting::query()
            ->whereIn('key', [self::PUBLIC_INTRO, self::SUPPORT_CONTACT, self::WORKSPACE_INTRO])
            ->get()
            ->mapWithKeys(function (SystemSetting $setting): array {
                $value = is_array($setting->value) ? ($setting->value['text'] ?? '') : '';

                return [$setting->key => (string) $value];
            })
            ->filter(fn (string $value): bool => $value !== '')
            ->all();

        return $this->values;
    }
}
