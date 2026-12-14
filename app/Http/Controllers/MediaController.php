<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function show(string $folder, string $year, string $month, string $name)
    {
        return $this->respond("{$folder}/{$year}/{$month}/{$name}");
    }

    public function application(string $year, string $month, string $name)
    {
        $response = $this->respond("ApplicationFormFiles/{$year}/{$month}/{$name}");
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function respond(string $path)
    {
        $disk = Storage::disk('legacy_media');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
