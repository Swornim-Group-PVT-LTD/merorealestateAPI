<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use Illuminate\Database\Eloquent\Model;

class MenuCategoryController extends LegacyRecordController
{
    protected const MODEL = MenuCategory::class;

    protected const PREFIX = 'cat01';

    protected const REQUIRED = ['categoryCode', 'categoryName'];

    protected const RESPONSE_NAMES = ['categoryName' => 'categoryTitle'];

    protected const UPLOAD = ['thumbnailimgfile', 'cat01thumbnail_img_path', 'CategoryThumbnailImages'];

    protected const FIELDS = [
        'categoryCode' => ['cat01category_code', 'string|max:10000'],
        'categoryName' => ['cat01category_title', 'string|max:10000'],
    ];

    protected const DEFAULTS = [
        'cat01category_code' => '',
        'cat01category_title' => '',
        'cat01thumbnail_img_path' => '',
    ];

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + [
            'thumbnailImagePath' => str_replace('\\', '/', $record->cat01thumbnail_img_path ?? ''),
        ];
    }
}
