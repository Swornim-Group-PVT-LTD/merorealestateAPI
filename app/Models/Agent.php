<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    protected $table = 'agent01profile';

    protected $primaryKey = 'agent01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'agent01created_date' => 'immutable_datetime',
        'agent01deleted' => 'boolean',
        'agent01status' => 'boolean',
        'agent01updated_date' => 'immutable_datetime',
    ];
}
