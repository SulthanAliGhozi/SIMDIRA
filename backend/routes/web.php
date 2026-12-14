<?php

use App\Http\Controllers\Api\ApiDocsController;
use App\Http\Controllers\Api\HealthApiController;
use App\Http\Middleware\EnsureApiDocsAccessible;
use Illuminate\Support\Facades\Route;

Route::get('/', [HealthApiController::class, 'index']);

Route::middleware([EnsureApiDocsAccessible::class])->group(function () {
    Route::get('/docs/api', [ApiDocsController::class, 'ui'])->name('api.docs.ui');
    Route::get('/docs/api.json', [ApiDocsController::class, 'spec'])->name('api.docs.spec');
});
