<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An editable structure preset for the course syllabus (DEC-150).
 */
class SyllabusPreset extends Model
{
    public const DEFAULT_KEY = 'pup-default';

    protected $table = 'syllabus_section_presets';

    protected $fillable = [
        'key',
        'name',
        'course_code',
        'program_key',
        'structure',
        'version',
        'is_default',
    ];

    protected $casts = [
        'structure' => 'array',
        'is_default' => 'boolean',
        'version' => 'integer',
    ];

    public function workspaces(): HasMany
    {
        return $this->hasMany(SyllabusWorkspace::class, 'preset_id');
    }

    /**
     * @return list<array{key: string, title: string, html: string}>
     */
    public function sections(): array
    {
        return $this->structure['sections'] ?? [];
    }

    public function html(): string
    {
        return collect($this->sections())->pluck('html')->implode('');
    }

    public function headerText(): string
    {
        return (string) ($this->structure['header'] ?? 'PUP-TAGUIG - COURSE SYLLABUS');
    }
}
