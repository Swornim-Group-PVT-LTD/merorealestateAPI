<?php

use App\Http\Middleware\NormalizeLegacyInput;
use App\Http\Middleware\RequireAdministrator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(static fn () => null);
        $middleware->api(append: [NormalizeLegacyInput::class]);
        $middleware->alias(['estate.admin' => RequireAdministrator::class]);
        $middleware->trimStrings(except: [
            'Password', 'password', 'ConfirmPassword', 'confirmPassword', 'confirmpassword',
            'CurrentPassword', 'currentPassword', 'currentpassword',
            'NewPassword', 'newPassword', 'newpassword',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $error) => $request->is('api/*', 'ApplicationFormFiles/*') || $request->expectsJson());
    })->create();
