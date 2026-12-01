<?php

namespace App\Support\Maintenance;

use App\Models\SystemSetting;
use App\Support\Audit\AuditService;
use App\Support\Rbac\PermissionEvaluator;

/**
 * Maintenance switches for the whole application (FoR Module 1).
 *
 * Three independent switches, all stored as JSON objects:
 *  - `maintenance.notice`            { enabled, message }
 *  - `maintenance.workspace_readonly`{ enabled }
 *  - `maintenance.public_paused`     { enabled }
 */
final class MaintenanceService
{
    public const NOTICE = 'maintenance.notice';

    public const WORKSPACE_READONLY = 'maintenance.workspace_readonly';

    public const PUBLIC_PAUSED = 'maintenance.public_paused';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $settings = null;

    public function __construct(private readonly PermissionEvaluator $permissions) {}

    /**
     * @return array{notices: array{enabled: bool, message: string}, workspace_readonly: array{enabled: bool}, public_paused: array{enabled: bool}}
     */
    public function all(): array
    {
        $settings = $this->load();

        return [
            'notices' => [
                'enabled' => (bool) ($settings[self::NOTICE]['enabled'] ?? false),
                'message' => (string) ($settings[self::NOTICE]['message'] ?? ''),
            ],
            'workspace_readonly' => [
                'enabled' => (bool) ($settings[self::WORKSPACE_READONLY]['enabled'] ?? false),
            ],
            'public_paused' => [
                'enabled' => (bool) ($settings[self::PUBLIC_PAUSED]['enabled'] ?? false),
            ],
        ];
    }

    public function noticeMessage(): ?string
    {
        $all = $this->all();

        if (! $all['notices']['enabled'] || $all['notices']['message'] === '') {
            return null;
        }

        return $all['notices']['message'];
    }

    public function workspaceReadOnly(): bool
    {
        return $this->all()['workspace_readonly']['enabled'];
    }

    public function publicPaused(): bool
    {
        return $this->all()['public_paused']['enabled'];
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function canBypass(array $actor): bool
    {
        return $this->permissions->allows($actor, 'maintenance.bypass');
    }

    /**
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    public function update(
        array $actor,
        bool $noticeEnabled,
        string $noticeMessage,
        bool $workspaceReadOnly,
        bool $publicPaused,
    ): void {
        $this->write(self::NOTICE, [
            'enabled' => $noticeEnabled,
            'message' => mb_substr(trim($noticeMessage), 0, 200),
        ], $actor);

        $this->write(self::WORKSPACE_READONLY, ['enabled' => $workspaceReadOnly], $actor);
        $this->write(self::PUBLIC_PAUSED, ['enabled' => $publicPaused], $actor);

        $this->settings = null;

        AuditService::record(
            'MAINTENANCE_SETTINGS_UPDATED',
            'Update the SyllabiHub maintenance switches',
            $actor,
            [
                'notice' => $noticeEnabled,
                'workspace_readonly' => $workspaceReadOnly,
                'public_paused' => $publicPaused,
            ],
            resourceType: 'system_setting',
        );
    }

    /**
     * @param  array<string, mixed>  $value
     * @param  array{issuer: string, subject: string, role_key: string}  $actor
     */
    private function write(string $key, array $value, array $actor): void
    {
        SystemSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'updated_by_subject' => (string) $actor['subject'],
                'updated_by_role' => (string) $actor['role_key'],
            ],
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function load(): array
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        $this->settings = SystemSetting::query()
            ->whereIn('key', [self::NOTICE, self::WORKSPACE_READONLY, self::PUBLIC_PAUSED])
            ->get()
            ->mapWithKeys(fn (SystemSetting $setting): array => [
                $setting->key => is_array($setting->value) ? $setting->value : [],
            ])
            ->all();

        return $this->settings;
    }
}
