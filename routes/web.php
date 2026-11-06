<?php

declare(strict_types=1);

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/login')->name('home');
Route::post('/locale', LocaleController::class)->name('locale.update');

require __DIR__.'/webhook.php';
require __DIR__.'/auth.php';
require __DIR__.'/app.php';

Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/cookies', 'legal.cookies')->name('legal.cookies');
Route::redirect('/source', config('app.source_url'))->name('legal.source');
Route::redirect('/license', config('app.license_url'))->name('legal.license');

Route::get('/docs', fn () => Inertia::render('Docs'))->name('docs');
