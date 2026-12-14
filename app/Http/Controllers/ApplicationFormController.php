<?php

namespace App\Http\Controllers;

use App\Models\ApplicationForm;
use App\Services\RealEstateMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ApplicationFormController extends LegacyRecordController
{
    protected const MODEL = ApplicationForm::class;

    protected const PREFIX = 'form01';

    protected const REQUIRED = ['firstName'];

    protected const FIELDS = [
        'firstName' => ['form01first_name', 'string|max:255'],
        'middleName' => ['form01middle_name', 'string|max:255'],
        'lastName' => ['form01last_name', 'string|max:255'],
        'address' => ['form01address', 'string|max:10000'],
        'emailAddress' => ['form01emali_address', 'email|max:255'],
        'contactNumber' => ['form01contact_num', 'string|max:255'],
        'description' => ['form01description', 'string|max:10000'],
    ];

    protected const DEFAULTS = [
        'form01first_name' => '',
        'form01last_name' => '',
        'form01address' => '',
        'form01emali_address' => '',
        'form01contact_num' => '',
    ];

    public function index(Request $request)
    {
        return $this->respondWithList($this->activeRecords()->latest('form01created_date')->limit(100));
    }

    public function filter(Request $request)
    {
        $data = $request->validate([
            'status' => 'nullable|boolean',
            'emailaddress' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:10000',
            'contactnumber' => 'nullable|string|max:255',
            'updateddate' => 'nullable|date',
        ]);
        $query = $this->activeRecords()->latest('form01created_date')->limit(100);

        foreach (['emailaddress' => 'form01emali_address', 'address' => 'form01address', 'contactnumber' => 'form01contact_num'] as $field => $column) {
            if (isset($data[$field])) {
                $query->whereRaw("{$column} LIKE ? ESCAPE '!'", ['%'.strtr($data[$field], [
                    '!' => '!!', '%' => '!%', '_' => '!_', '[' => '![',
                ]).'%']);
            }
        }

        if (isset($data['status'])) {
            $query->where('form01status', $data['status']);
        }

        if (isset($data['updateddate'])) {
            $query->where('form01created_date', '<=', Illuminate\Support\Carbon::parse($data['updateddate']));
        }

        return $this->respondWithList($query);
    }

    protected function query(): Builder
    {
        return parent::query()->with(['files' => fn ($files) => $files
            ->where('form02status', true)->where('form02deleted', false)]);
    }

    protected function extraRules(bool $creating): array
    {
        return $creating ? [
            'applicationformfile.imgfile' => 'sometimes|array|max:20',
            'applicationformfile.imgfile.*' => RealEstateMedia::IMAGE,
        ] : [];
    }

    protected function afterSave(Model $record, array $data, bool $creating): void
    {
        $this->attachImages($record, data_get($data, 'applicationformfile.imgfile', []), 'form02', 'ApplicationFormFiles');
    }

    protected function serialize(Model $record): array
    {
        $response = parent::serialize($record);
        $response['description'] ??= '';

        return $response + $this->auditDates($record) + [
            'images' => $record->files->map(fn (Model $file) => $this->imageResponse($file, 'form02'))->all(),
            'newImgFile' => null,
        ];
    }
}
