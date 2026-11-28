<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    //
    use HasFactory;
    protected $fillable= [
        'name',
        'description',
    ];
    public function role(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_permission',
            'permission_id',
            'role_id'
        );
    }
    public function rolePermissions(): HasMany{
        return $this->hasMany(RolePermissions::class);
    }


}
