<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carousel extends Model
{
    protected $table = 'car01caruosel';

    protected $primaryKey = 'car01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'car01created_date' => 'immutable_datetime',
        'car01deleted' => 'boolean',
        'car01status' => 'boolean',
        'car01updated_date' => 'immutable_datetime',
    ];
}
