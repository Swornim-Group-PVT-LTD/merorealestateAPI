<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductFile extends Model
{
    protected $table = 'pro02product_files';

    protected $primaryKey = 'pro02uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'pro02created_date' => 'immutable_datetime',
        'pro02deleted' => 'boolean',
        'pro02status' => 'boolean',
        'pro02updated_date' => 'immutable_datetime',
    ];
}
