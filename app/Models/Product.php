<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'pro01product';

    protected $primaryKey = 'pro01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'pro01area' => 'double',
        'pro01bathroom_count' => 'integer',
        'pro01created_date' => 'immutable_datetime',
        'pro01deleted' => 'boolean',
        'pro01parking_count' => 'integer',
        'pro01price' => 'double',
        'pro01property_stats' => 'integer',
        'pro01room_count' => 'integer',
        'pro01status' => 'boolean',
        'pro01updated_date' => 'immutable_datetime',
    ];

    public function files()
    {
        return $this->hasMany(ProductFile::class, 'pro02pro01uin', 'pro01uin');
    }
}
