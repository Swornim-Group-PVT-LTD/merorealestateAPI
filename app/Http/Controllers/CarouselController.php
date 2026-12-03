<?php

namespace App\Http\Controllers;

use App\Models\Carousel;
use App\Services\RealEstateMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CarouselController extends LegacyRecordController
{
    protected const MODEL = Carousel::class;

    protected const PREFIX = 'car01';

    protected const FIELDS = [
        'caruoselTitle' => ['car01title', 'string|max:255'],
        'caruoselDescription' => ['car01description', 'string|max:10000'],
        'caruoselLink' => ['car01link', 'string|max:2048'],
    ];

    protected const DEFAULTS = ['car01title' => '', 'car01description' => '', 'car01link' => ''];

    public function store(Request $request)
    {
        $data = $request->validate([
            'caruoseldetailsvm' => 'required|array|max:20',
            'caruoseldetailsvm.*.caruoseltitle' => 'nullable|string|max:255',
            'caruoseldetailsvm.*.caruoseldescription' => 'nullable|string|max:10000',
            'caruoseldetailsvm.*.caruosellink' => 'nullable|string|max:2048',
            'caruoseldetailsvm.*.imgfile' => 'required|'.RealEstateMedia::IMAGE,
        ]);

        return $this->media->transaction(function () use ($request, $data) {
            foreach ($data['caruoseldetailsvm'] as $slide) {
                $file = $slide['imgfile'];
                $record = new Carousel([
                    'car01uin' => (string) Str::uuid(),
                    'car01img_name' => $file->getClientOriginalName(),
                    'car01img_path' => $this->media->store($file, 'CaruoselImages'),
                    'car01created_name' => $request->user()->UserName,
                    'car01created_date' => now(),
                    'car01status' => true,
                    'car01deleted' => false,
                ] + self::DEFAULTS);
                $this->writeRecord($request, $record, $slide);
            }

            return $this->saved();
        });
    }

    protected function serialize(Model $record): array
    {
        return parent::serialize($record) + $this->auditDates($record) + [
            'imageName' => $record->car01img_name,
            'imagePath' => str_replace('\\', '/', $record->car01img_path),
        ];
    }
}
