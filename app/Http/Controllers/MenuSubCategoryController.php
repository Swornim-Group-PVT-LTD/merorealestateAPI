<?php

namespace App\Http\Controllers;

use App\Models\MenuSubCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class MenuSubCategoryController extends LegacyRecordController
{
    protected const MODEL = MenuSubCategory::class;

    protected const PREFIX = 'cat02';

    protected const REQUIRED = ['categoryId', 'subCategoryCode', 'subCategoryName'];

    protected const RESPONSE_NAMES = ['subCategoryName' => 'subCategoryTitle', 'categoryId' => 'categoryID'];

    protected const UPLOAD = ['thumbnailimgfile', 'cat02thumbnail_img_path', 'SubCategoryThumbnailImages'];

    protected const FIELDS = [
        'categoryId' => ['cat02cat01uin', 'string|max:450|exists:cat01menu_category,cat01uin'],
        'subCategoryCode' => ['cat02sub_category_code', 'string|max:10000'],
        'subCategoryName' => ['cat02sub_category_title', 'string|max:10000'],
    ];

    protected const DEFAULTS = [
        'cat02cat01uin' => '',
        'cat02sub_category_code' => '',
        'cat02sub_category_title' => '',
        'cat02thumbnail_img_path' => '',
    ];

    public function byCategory(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:450']);

        return $this->respondWithList($this->activeRecords()->where('cat02cat01uin', $data['id']));
    }

    protected function query(): Builder
    {
        return parent::query()->with('category');
    }

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + [
            'categoryTitle' => $record->category?->cat01category_title,
            'thumbnailImagePath' => str_replace('\\', '/', $record->cat02thumbnail_img_path ?? ''),
        ];
    }
}
