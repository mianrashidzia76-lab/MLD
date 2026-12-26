<?php

use App\Http\Controllers\PublicInstructionsController;
use App\Http\Middleware\WebsiteIntakeOrigin;
use Illuminate\Support\Facades\Route;

// Public intake has no access to CRM sessions, accounts, case records or files.
Route::prefix('website-intake')->middleware(WebsiteIntakeOrigin::class)->group(function () {
    Route::options('/submissions', fn () => response()->noContent());
    Route::post('/submissions', [PublicInstructionsController::class, 'store'])
        ->middleware('throttle:5,1,website-intake:');
});
