<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\EnsureTenantAdmin;
use App\Http\Middleware\EnsureUserApproved;
use App\Http\Middleware\SetSuperAdminTenantContext;
use App\Http\Middleware\SetTenantAdminContext;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'approved' => EnsureUserApproved::class,
            'admin' => EnsureAdmin::class,
            'module' => EnsureModuleEnabled::class,
            'superadmin' => EnsureSuperAdmin::class,
            'tenant.active' => EnsureTenantActive::class,
            'tenant.admin' => EnsureTenantAdmin::class,
            'tenant.admin.context' => SetTenantAdminContext::class,
            'superadmin.tenant.context' => SetSuperAdminTenantContext::class,
        ]);
        $middleware->prependToGroup('web', SetTenantContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
