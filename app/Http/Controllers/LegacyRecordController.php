<?php

namespace App\Http\Controllers;

use App\Services\RealEstateMedia;
use App\Services\RealEstateRichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

abstract class LegacyRecordController extends Controller
{
    protected const MODEL = '';

    protected const PREFIX = '';

    protected const FIELDS = [];

    protected const RESPONSE_NAMES = [];

    protected const RICH_TEXT = [];

    protected const REQUIRED = [];

    protected const UPLOAD = null;

    protected const DEFAULTS = [];

    public function __construct(protected RealEstateMedia $media) {}

    public function index(Request $request)
    {
        return $this->respondWithList($this->activeRecords());
    }

    public function show(Request $request)
    {
        $data = $request->validate(['id' => 'required|string|max:450']);

        return $this->serialize($this->query()->findOrFail($data['id']));
    }

    public function store(Request $request)
    {
        $data = $this->validateRecord($request, true);

        return $this->media->transaction(function () use ($request, $data) {
            $record = new (static::MODEL);
            $record->setAttribute($record->getKeyName(), (string) Str::uuid());
            $record->fill(static::DEFAULTS + [
                static::PREFIX.'status' => true,
                static::PREFIX.'deleted' => false,
                static::PREFIX.'created_date' => now(),
                static::PREFIX.'created_name' => $request->user()?->UserName ?? 'Public',
            ]);
            $this->writeRecord($request, $record, $data);

            return $this->saved();
        });
    }

    public function update(Request $request)
    {
        $data = $this->validateRecord($request, false);

        return $this->media->transaction(function () use ($request, $data) {
            $record = $this->query()->lockForUpdate()->findOrFail($data['id']);
            $this->writeRecord($request, $record, $data);

            // Reload through the detail query so related files reflect the saved changes.
            return $this->saved() + [
                'data' => $this->serialize($this->query()->findOrFail($record->getKey())),
            ];
        });
    }

    protected function validateRecord(Request $request, bool $creating): array
    {
        $rules = $creating ? [] : [
            'id' => 'required|string|max:450',
            'status' => 'sometimes|boolean',
            'deleted' => 'sometimes|boolean',
        ];

        foreach (static::FIELDS as $input => [$column, $rule]) {
            if ($this->allowsField($input, $creating)) {
                $presence = $creating && in_array($input, static::REQUIRED, true) ? 'required' : 'sometimes|nullable';
                $rules[strtolower($input)] = "{$presence}|{$rule}";
            }
        }

        if ($upload = $this->upload($creating)) {
            $rules[$upload[0]] = 'sometimes|nullable|'.RealEstateMedia::IMAGE;
        }

        return $request->validate($rules + $this->extraRules($creating));
    }

    protected function allowsField(string $input, bool $creating): bool
    {
        return true;
    }

    protected function extraRules(bool $creating): array
    {
        return [];
    }

    protected function upload(bool $creating): ?array
    {
        return static::UPLOAD;
    }

    protected function writeRecord(Request $request, Model $record, array $data): void
    {
        $creating = ! $record->exists;

        foreach (static::FIELDS as $input => [$column]) {
            $key = strtolower($input);
            if (array_key_exists($key, $data)) {
                $value = $data[$key] ?? (static::DEFAULTS[$column] ?? null);
                if (in_array($key, static::RICH_TEXT, true) && is_string($value)) {
                    $value = app(RealEstateRichText::class)->sanitize($value);
                }
                $record->setAttribute($column, $value);
            }
        }

        foreach (['status', 'deleted'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $record->setAttribute(static::PREFIX.$flag, $data[$flag]);
            }
        }

        if (($upload = $this->upload($creating)) && $request->hasFile($upload[0])) {
            [$field, $column, $folder] = $upload;
            $record->setAttribute($column, $this->media->store($request->file($field), $folder));
        }

        $record->setAttribute(static::PREFIX.'updated_date', now());
        $record->setAttribute(static::PREFIX.'updated_name', $request->user()?->UserName ?? 'Public');
        $this->beforeSave($record, $data, $creating);
        $record->save();
        $this->afterSave($record, $data, $creating);
    }

    protected function beforeSave(Model $record, array $data, bool $creating): void {}

    protected function afterSave(Model $record, array $data, bool $creating): void {}

    protected function attachImages(Model $record, array $files, string $prefix, string $folder): void
    {
        foreach ($files as $file) {
            /** @var UploadedFile $file */
            $record->files()->create([
                $prefix.'uin' => (string) Str::uuid(),
                $prefix.'img_path' => $this->media->store($file, $folder),
                $prefix.'img_name' => $file->getClientOriginalName(),
                $prefix.'status' => true,
                $prefix.'deleted' => false,
                $prefix.'created_date' => now(),
                $prefix.'updated_date' => now(),
                $prefix.'created_name' => $record->{static::PREFIX.'updated_name'},
                $prefix.'updated_name' => $record->{static::PREFIX.'updated_name'},
            ]);
        }
    }

    protected function activeRecords(): Builder
    {
        return $this->query()->where(static::PREFIX.'deleted', false);
    }

    protected function query(): Builder
    {
        return (static::MODEL)::query();
    }

    protected function respondWithList(Builder $query)
    {
        return $query->get()->map(fn (Model $record) => $this->serialize($record));
    }

    protected function serialize(Model $record): array
    {
        $response = [
            'id' => $record->getKey(),
            'status' => $record->{static::PREFIX.'status'},
            'deleted' => $record->{static::PREFIX.'deleted'},
        ];

        foreach (static::FIELDS as $input => [$column]) {
            $response[static::RESPONSE_NAMES[$input] ?? $input] = $record->{$column};
        }

        return $response;
    }

    protected function auditDates(Model $record): array
    {
        return [
            'createdDate' => $record->{static::PREFIX.'created_date'}?->format('Y-m-d\TH:i:s.u'),
            'updatedDate' => $record->{static::PREFIX.'updated_date'}?->format('Y-m-d\TH:i:s.u'),
        ];
    }

    protected function imageResponse(Model $record, string $prefix): array
    {
        return [
            'imageId' => $record->getKey(),
            'name' => $record->{$prefix.'img_name'},
            'filePath' => str_replace('\\', '/', $record->{$prefix.'img_path'} ?? ''),
            'uploadedDate' => $record->{$prefix.'updated_date'}?->format('Y-m-d\TH:i:s.u'),
        ];
    }

    protected function saved(): array
    {
        return [
            'ref_id' => null,
            'status' => true,
            'error_msg' => null,
            'error_sms_otp' => null,
            'error_email_otp' => null,
            'online_form2_pase_link' => null,
        ];
    }
}
