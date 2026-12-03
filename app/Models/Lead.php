<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $table = 'lead01lead_info';

    protected $primaryKey = 'lead01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'lead01created_date' => 'immutable_datetime',
        'lead01deleted' => 'boolean',
        'lead01status' => 'boolean',
        'lead01updated_date' => 'immutable_datetime',
    ];
}
