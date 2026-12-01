<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    $middleware->alias([
        'role'  => \App\Http\Middleware\RoleMiddleware::class,
        'aktif' => \App\Http\Middleware\EnsureUserActive::class,
    ]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // Arahkan 419 Page Expired (token kedaluwarsa) ke halaman Login dengan pesan ramah
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman telah berakhir. Silakan muat ulang dan masuk kembali.'], 419);
            }

            return redirect()->route('login')
                ->withErrors(['username' => 'Sesi halaman telah berakhir. Silakan masuk kembali.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman telah berakhir. Silakan muat ulang dan masuk kembali.'], 419);
            }

            return redirect()->route('login')
                ->withErrors(['username' => 'Sesi halaman telah berakhir. Silakan masuk kembali.']);
        });
    })->create();
