<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuCategory extends Model
{
    protected $table = 'cat01menu_category';

    protected $primaryKey = 'cat01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'cat01created_date' => 'immutable_datetime',
        'cat01deleted' => 'boolean',
        'cat01status' => 'boolean',
        'cat01updated_date' => 'immutable_datetime',
    ];
}
