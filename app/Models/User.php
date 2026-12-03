<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $hidden = ['PasswordHash', 'SecurityStamp', 'ConcurrencyStamp'];

    public function getAuthPasswordName(): string
    {
        return 'PasswordHash';
    }

    protected $table = 'AspNetUsers';

    protected $primaryKey = 'Id';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'AccessFailedCount' => 'integer',
        'EmailConfirmed' => 'boolean',
        'LockoutEnabled' => 'boolean',
        'LockoutEnd' => 'immutable_datetime',
        'PhoneNumberConfirmed' => 'boolean',
        'TwoFactorEnabled' => 'boolean',
    ];

    public function profile()
    {
        return $this->hasOne(UserProfile::class, 'usr01uin', 'Id');
    }
}
