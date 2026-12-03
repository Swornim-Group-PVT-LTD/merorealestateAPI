<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationFile extends Model
{
    protected $table = 'form02application_files';

    protected $primaryKey = 'form02uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'form02created_date' => 'immutable_datetime',
        'form02deleted' => 'boolean',
        'form02status' => 'boolean',
        'form02updated_date' => 'immutable_datetime',
    ];
}
