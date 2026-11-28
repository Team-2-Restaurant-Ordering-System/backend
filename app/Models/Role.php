<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    //
    use HasFactory;
    protected $fillable = [
        'name',
        'description',
    ];
    public function users(): HasMany{
        return $this->hasMany(user::class);
    }
    public function permissions(): BelongToMany{
        return $this->belongToMany(
            Permissions::class,
            'role_permissions',
            'role_id',
            'permission_id'
        );
    }

    public function rolePermissions(): HasMany{
        return $this-> hasMany(RolePermissions::class);
    }
}
