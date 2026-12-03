<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RealEstateMedia
{
    public const IMAGE = 'file|mimes:jpg,jpeg,png|max:10240';

    private array $uploaded = [];

    public function transaction(callable $operation): mixed
    {
        try {
            return DB::transaction($operation);
        } catch (Throwable $error) {
            Storage::disk('legacy_media')->delete($this->uploaded);

            throw $error;
        } finally {
            $this->uploaded = [];
        }
    }

    public function store(UploadedFile $file, string $folder): string
    {
        $filename = Str::uuid().'.'.$file->extension();
        $path = $file->storeAs($folder.'/'.now()->format('Y/m'), $filename, 'legacy_media');

        if ($path === false) {
            throw new RuntimeException('Unable to store uploaded image.');
        }

        $this->uploaded[] = $path;

        return $path;
    }
}
