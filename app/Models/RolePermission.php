<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    //
    use HasFactory;
    protected $table = 'role_permissions';
    public $timestamps = false;
    protected $fillable = [
        'role_id',
        'permission_id'
    ];
    public function role(): BelongTo
    {
        return $this->belongsTo(Role::class);
    }
    public function permission(): BelongTo
    {
        return $this->belongsTo(Permission::class);
    }

}
