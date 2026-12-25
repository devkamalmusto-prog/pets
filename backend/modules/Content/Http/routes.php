<?php

use Illuminate\Support\Facades\Route;
use Modules\Content\Http\OverviewController;
use Modules\Content\Http\SiteController;

Route::prefix('public')->controller(SiteController::class)->group(function (): void {
    Route::get('site', 'show');
    Route::get('pages/{slug}', 'page');
    Route::get('sitemap/{chunk?}', 'sitemap')->whereNumber('chunk');
});

Route::get('admin/overview', OverviewController::class)->middleware(['auth:sanctum', 'can:admin.view']);
