<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\RealEstateMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductController extends LegacyRecordController
{
    protected const MODEL = Product::class;

    protected const PREFIX = 'pro01';

    protected const REQUIRED = ['productName', 'productCode'];

    protected const RICH_TEXT = ['description', 'details'];

    protected const FIELDS = [
        'productName' => ['pro01name', 'string|max:255'],
        'productCode' => ['pro01code', 'string|max:255'],
        'categoryId' => ['pro01cat01uin', 'string|max:450'],
        'subCategoryId' => ['pro01cat02uin', 'string|max:450'],
        'price' => ['pro01price', 'numeric|min:0'],
        'address' => ['pro01address', 'string|max:10000'],
        'mapLink' => ['pro01map_link', 'string|max:2048'],
        'videoLink' => ['pro01video_link', 'string|max:2048'],
        'description' => ['pro01description', 'string|max:100000'],
        'details' => ['pro01details', 'string|max:100000'],
        'roomCount' => ['pro01room_count', 'integer|between:0,2147483647'],
        'bathRoomCount' => ['pro01bathroom_count', 'integer|between:0,2147483647'],
        'parkingCount' => ['pro01parking_count', 'integer|between:0,2147483647'],
        'area' => ['pro01area', 'numeric|min:0'],
        'propertyStatus' => ['pro01property_stats', 'integer|between:0,6'],
    ];

    protected const DEFAULTS = [
        'pro01cat01uin' => '',
        'pro01cat02uin' => '',
        'pro01price' => 0,
        'pro01address' => '',
        'pro01map_link' => '',
        'pro01video_link' => '',
        'pro01description' => '',
        'pro01details' => '',
        'pro01room_count' => 0,
        'pro01bathroom_count' => 0,
        'pro01parking_count' => 0,
        'pro01area' => 0,
        'pro01property_stats' => 0,
    ];

    private const STATUS_NAMES = ['Sale', 'Sold', 'OnLease', 'Leased', 'Rent', 'Buy', 'UnderManagement'];

    public function index(Request $request)
    {
        return $this->respondWithList($this->activeRecords()->latest('pro01created_date'));
    }

    public function filter(Request $request)
    {
        $filters = [
            'categoryid' => ['pro01cat01uin', '=', 'string|max:450'],
            'subcategoryid' => ['pro01cat02uin', '=', 'string|max:450'],
            'roomcount' => ['pro01room_count', '=', 'integer'],
            'bathroomcount' => ['pro01bathroom_count', '=', 'integer'],
            'parkingcount' => ['pro01parking_count', '=', 'integer'],
            'minprice' => ['pro01price', '>=', 'numeric'],
            'maxprice' => ['pro01price', '<=', 'numeric'],
            'minarea' => ['pro01area', '>=', 'numeric'],
            'maxarea' => ['pro01area', '<=', 'numeric'],
        ];
        $data = $request->validate(array_map(fn ($filter) => 'nullable|'.$filter[2], $filters));
        $query = $this->activeRecords()->latest('pro01created_date')->limit(100);

        foreach (array_filter($data, fn ($value) => $value !== null) as $field => $value) {
            [$column, $operator] = $filters[$field];
            $query->where($column, $operator, $value);
        }

        return $this->respondWithList($query);
    }

    public function byCategory(Request $request)
    {
        return $this->byGroup($request, 'pro01cat01uin');
    }

    public function bySubCategory(Request $request)
    {
        return $this->byGroup($request, 'pro01cat02uin');
    }

    public function statuses(): array
    {
        return array_map(
            fn (int $value, string $name) => ['bindField' => (string) $value, 'displayField' => $name],
            array_keys(self::STATUS_NAMES),
            self::STATUS_NAMES,
        );
    }

    public function destroy(Request $request): array
    {
        $data = $request->validate(['id' => 'required|string|max:450']);

        return $this->media->transaction(function () use ($request, $data) {
            $product = Product::lockForUpdate()->findOrFail($data['id']);
            $product->update([
                'pro01status' => false,
                'pro01deleted' => true,
                'pro01updated_date' => now(),
                'pro01updated_name' => $request->user()->UserName,
            ]);

            return $this->saved();
        });
    }

    protected function query(): Builder
    {
        return parent::query()->with(['files' => fn ($files) => $files
            ->where('pro02status', true)->where('pro02deleted', false)]);
    }

    protected function extraRules(bool $creating): array
    {
        return $creating ? [
            'productfiles.imgfile' => 'sometimes|array|max:20',
            'productfiles.imgfile.*' => RealEstateMedia::IMAGE,
        ] : [
            'images' => 'sometimes|array',
            'images.*.imageid' => 'nullable|string|max:450',
            'newimgfile' => 'sometimes|array|max:20',
            'newimgfile.*' => RealEstateMedia::IMAGE,
            'thumbnailimgpath' => 'sometimes|nullable|string|max:2048',
        ];
    }

    protected function upload(bool $creating): array
    {
        return [$creating ? 'thumbnailimg' : 'newthumbnailimg', 'pro01thumbnail_img_path', 'ProductThumbnail'];
    }

    protected function beforeSave(Model $record, array $data, bool $creating): void
    {
        foreach (['description' => 'Short summary', 'details' => 'Full details'] as $field => $label) {
            if (array_key_exists($field, $data) && strlen($record->{'pro01'.$field}) > 65535) {
                throw ValidationException::withMessages([
                    $field => "The {$label} is too large to save. Shorten the text or remove some formatting.",
                ]);
            }
        }

        if (! $creating && array_key_exists('thumbnailimgpath', $data)
            && ! isset($data['newthumbnailimg']) && empty($data['thumbnailimgpath'])) {
            $record->pro01thumbnail_img_path = '';
        }
    }

    protected function afterSave(Model $record, array $data, bool $creating): void
    {
        if (! $creating && array_key_exists('images', $data)) {
            $retained = collect($data['images'])->pluck('imageid')->filter()->all();
            $record->files()->where('pro02deleted', false)->where('pro02status', true)
                ->whereNotIn('pro02uin', $retained)->update([
                    'pro02deleted' => true,
                    'pro02status' => false,
                    'pro02updated_date' => now(),
                    'pro02updated_name' => $record->pro01updated_name,
                ]);
        }

        $files = $creating ? data_get($data, 'productfiles.imgfile', []) : ($data['newimgfile'] ?? []);
        $this->attachImages($record, $files, 'pro02', 'ProductImages');
    }

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + $this->auditDates($record) + [
            'propertyStatusValue' => self::STATUS_NAMES[$record->pro01property_stats] ?? (string) $record->pro01property_stats,
            'thumbnailImgPath' => str_replace('\\', '/', $record->pro01thumbnail_img_path ?? ''),
            'images' => $record->files->map(fn (Model $file) => $this->imageResponse($file, 'pro02'))->all(),
            'newImgFile' => null,
            'newThumbnailImg' => null,
        ];
    }

    private function byGroup(Request $request, string $column)
    {
        $data = $request->validate(['id' => 'required|string|max:450']);

        return $this->respondWithList($this->activeRecords()->where($column, $data['id']));
    }
}
