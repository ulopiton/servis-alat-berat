<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'username',
        'password',
        'role',
        'created_by',
        'updated_by',
        'posted_by',
    ];

    protected $hidden = [
        'password',
    ];

    public function canAccessRole(string $role): bool
    {
        return $this->role === 'it_support' || $this->role === $role;
    }
}
