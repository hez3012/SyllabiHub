<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only readiness transition history for a template package.
 */
class TemplatePackageTransition extends Model
{
    protected $fillable = [
        'template_package_id',
        'from_status',
        'to_status',
        'actor_issuer',
        'actor_subject',
        'actor_role',
        'note',
    ];

    public function templatePackage(): BelongsTo
    {
        return $this->belongsTo(TemplatePackage::class);
    }
}
