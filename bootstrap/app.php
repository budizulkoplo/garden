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
        $middleware->alias([
            'checklogin' => \App\Http\Middleware\CheckLogin::class,
            'companyunit' => \App\Http\Middleware\EnsureCompanyUnit::class,
            'systemadmin' => \App\Http\Middleware\EnsureSystemAdmin::class,
            'menuaccess' => \App\Http\Middleware\EnsureMenuAccess::class,
            'employeeportal' => \App\Http\Middleware\EnsureEmployeePortalAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
