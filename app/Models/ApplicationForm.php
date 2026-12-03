<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationForm extends Model
{
    protected $table = 'form01application';

    protected $primaryKey = 'form01uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'form01created_date' => 'immutable_datetime',
        'form01deleted' => 'boolean',
        'form01status' => 'boolean',
        'form01updated_date' => 'immutable_datetime',
    ];

    public function files()
    {
        return $this->hasMany(ApplicationFile::class, 'form02form01uin', 'form01uin');
    }
}
