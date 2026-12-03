<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuSubCategory extends Model
{
    protected $table = 'cat02menu_sub_category';

    protected $primaryKey = 'cat02uin';

    protected $keyType = 'string';

    protected $guarded = [];

    public $incrementing = false;

    public $timestamps = false;

    protected $casts = [
        'cat02created_date' => 'immutable_datetime',
        'cat02deleted' => 'boolean',
        'cat02status' => 'boolean',
        'cat02updated_date' => 'immutable_datetime',
    ];

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'cat02cat01uin', 'cat01uin');
    }
}
