<?php

use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ['name' => 'Mero Real Estate API']);

$mediaPath = [
    'year' => '[0-9]{4}',
    'month' => '0[1-9]|1[0-2]',
    'name' => '[A-Za-z0-9_-]+\.(?i:jpg|jpeg|png)',
];

Route::get('{folder}/{year}/{month}/{name}', [MediaController::class, 'show'])
    ->where($mediaPath + ['folder' => 'AgentProfileImages|CaruoselImages|CategoryThumbnailImages|SubCategoryThumbnailImages|ProductImages|ProductThumbnail|ProfileImages']);

Route::get('ApplicationFormFiles/{year}/{month}/{name}', [MediaController::class, 'application'])
    ->where($mediaPath)->middleware(['auth:sanctum', 'estate.admin']);
