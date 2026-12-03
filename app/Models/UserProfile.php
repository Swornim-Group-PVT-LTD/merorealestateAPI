<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $table = 'usr01users';

    protected $primaryKey = 'usr01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'can_view_all_data' => 'boolean',
        'can_view_all_department' => 'boolean',
        'usr01approved' => 'boolean',
        'usr01created_date' => 'immutable_datetime',
        'usr01deleted' => 'boolean',
        'usr01status' => 'boolean',
        'usr01updated_date' => 'immutable_datetime',
    ];
}
