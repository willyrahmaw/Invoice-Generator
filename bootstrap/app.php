<?php

use App\Http\Middleware\CatatVisitor;
use App\Http\Middleware\CekRole;
use App\Http\Middleware\KeamananAplikasi;
use App\Http\Middleware\PastikanAktif;
use App\Http\Middleware\PastikanPunyaUsaha;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(KeamananAplikasi::class);
        $middleware->appendToGroup('web', CatatVisitor::class);

        $middleware->alias([
            'aktif' => PastikanAktif::class,
            'role' => CekRole::class,
            'punya_usaha' => PastikanPunyaUsaha::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
