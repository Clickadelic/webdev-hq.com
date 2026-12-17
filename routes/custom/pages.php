<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactpageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'index'])->name('index');

Route::group(['prefix' => 'legal'], function () {
	Route::get('/cookie-policy', [PageController::class, 'cookiePolicy'])->name('cookie-policy');
	Route::get('/disclaimer', [PageController::class, 'disclaimer'])->name('disclaimer');
	Route::get('/legal-notice', [PageController::class, 'legalNotice'])->name('legal-notice');
	Route::get('/privacy-policy', [PageController::class, 'privatePolicy'])->name('privacy-policy');
	Route::get('/terms-of-service', [PageController::class, 'termsOfService'])->name('terms-of-service');
});

Route::get('/contact', [ContactpageController::class, 'index'])->name('contact.index');

Route::get('/chrome-extensions', [PageController::class, 'chromeExtensions'])->name('chrome-extensions.index');
Route::get('/chrome-extensions/new-tab-extension', [PageController::class, 'newTabExtension'])->name('chrome-extensions.newTabExtension');
Route::get('/chrome-extensions/debugger-extension', [PageController::class, 'debuggerExtension'])->name('chrome-extensions.debuggerExtension');
