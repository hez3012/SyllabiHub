<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermissionDefault extends Model
{
    protected $fillable = [
        'profile_key',
        'permission_key',
        'effect',
    ];
}
