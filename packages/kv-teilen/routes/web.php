<?php

use Illuminate\Support\Facades\Route;
use Inovector\Mixpost\Http\Middleware\Auth as MixpostAuth;
use Inovector\Mixpost\Http\Middleware\HandleInertiaRequests;
use KvEmsland\MixpostTeilen\Http\Controllers\BeitragController;
use KvEmsland\MixpostTeilen\Http\Controllers\CloudController;
use KvEmsland\MixpostTeilen\Http\Controllers\HinweiseController;
use KvEmsland\MixpostTeilen\Http\Controllers\IdeenApiController;
use KvEmsland\MixpostTeilen\Http\Controllers\OeffentlichController;
use KvEmsland\MixpostTeilen\Http\Controllers\ProfilesController;
use KvEmsland\MixpostTeilen\Http\Controllers\SerienController;
use KvEmsland\MixpostTeilen\Http\Controllers\UsersController;
use KvEmsland\MixpostTeilen\Http\Middleware\NurAdmin;
use KvEmsland\MixpostTeilen\Http\Middleware\ApiToken;

// Seite „Profiles“ (Instagram-Profile + Telegram-Gruppe)
Route::middleware(['web', MixpostAuth::class, HandleInertiaRequests::class])
    ->prefix('profiles')
    ->name('kv.profiles.')
    ->group(function () {
        Route::get('/', [ProfilesController::class, 'index'])->name('index');
        Route::post('/', [ProfilesController::class, 'store'])->name('store');
        Route::post('sort', [ProfilesController::class, 'sort'])->name('sort');
        Route::put('{profile}', [ProfilesController::class, 'update'])->whereNumber('profile')->name('update');
        Route::delete('{profile}', [ProfilesController::class, 'destroy'])->whereNumber('profile')->name('delete');
    });

// Seite „Recurring posts“
Route::middleware(['web', MixpostAuth::class, HandleInertiaRequests::class])
    ->prefix('recurring')
    ->name('kv.series.')
    ->group(function () {
        Route::get('/', [SerienController::class, 'index'])->name('index');
        Route::post('/', [SerienController::class, 'store'])->name('store');
        Route::put('{serie}', [SerienController::class, 'update'])->whereNumber('serie')->name('update');
        Route::delete('{serie}', [SerienController::class, 'destroy'])->whereNumber('serie')->name('delete');
    });

// Admin Console → Users (nur Admin)
Route::middleware(['web', MixpostAuth::class, HandleInertiaRequests::class, NurAdmin::class])
    ->prefix('admin/users')
    ->name('kv.users.')
    ->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('index');
        Route::post('/', [UsersController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::post('{user}/password', [UsersController::class, 'passwortNeu'])->whereNumber('user')->middleware('throttle:20,1')->name('password');
        Route::delete('{user}', [UsersController::class, 'destroy'])->whereNumber('user')->name('delete');
    });

// Admin-Konsole → Pop-ups (nur Admin)
Route::middleware(['web', MixpostAuth::class, HandleInertiaRequests::class, NurAdmin::class])
    ->prefix('admin/popups')
    ->name('kv.popups.')
    ->group(function () {
        Route::get('/', [HinweiseController::class, 'index'])->name('index');
        Route::post('/', [HinweiseController::class, 'store'])->name('store');
        Route::put('{popup}', [HinweiseController::class, 'update'])->whereNumber('popup')->name('update');
        Route::delete('{popup}', [HinweiseController::class, 'destroy'])->whereNumber('popup')->name('delete');
    });

// Für alle: Pop-ups gesehen, Sprache wählen
Route::middleware(['web', MixpostAuth::class])
    ->prefix('kv')
    ->name('kv.')
    ->group(function () {
        Route::post('popups/seen', [HinweiseController::class, 'gesehen'])->name('popups.seen');
        Route::post('language', [HinweiseController::class, 'sprache'])->name('language');
    });

// JSON für den Editor: Kommentare, Gruppe benachrichtigen, als gepostet markieren
Route::middleware(['web', MixpostAuth::class])
    ->prefix('kv/posts/{post}')
    ->name('kv.posts.')
    ->group(function () {
        Route::get('/', [BeitragController::class, 'show'])->whereUuid('post')->name('show');
        Route::post('comments', [BeitragController::class, 'kommentar'])->whereUuid('post')->middleware('throttle:30,1')->name('comments.store');
        Route::delete('comments/{kommentar}', [BeitragController::class, 'kommentarLoeschen'])->whereUuid('post')->whereNumber('kommentar')->name('comments.delete');
        Route::post('notify-group', [BeitragController::class, 'update'])->whereUuid('post')->middleware('throttle:6,1')->name('notify');
        Route::post('posted', [BeitragController::class, 'gepostet'])->whereUuid('post')->name('posted');
        Route::delete('/', [BeitragController::class, 'loeschen'])->whereUuid('post')->name('delete');
        Route::get('public-link', [OeffentlichController::class, 'status'])->whereUuid('post')->name('public');
        Route::post('public-link', [OeffentlichController::class, 'anlegen'])->whereUuid('post')->name('public.create');
        Route::delete('public-link', [OeffentlichController::class, 'abschalten'])->whereUuid('post')->name('public.delete');
        Route::get('files', [CloudController::class, 'beitragDateien'])->whereUuid('post')->name('files');
        Route::post('files/folder', [CloudController::class, 'beitragOrdner'])->whereUuid('post')->name('files.folder');
        Route::delete('files', [CloudController::class, 'beitragLoeschen'])->whereUuid('post')->name('files.delete');
    });

// Media Library → Cloud
Route::middleware(['web', MixpostAuth::class])
    ->prefix('kv/cloud')
    ->name('kv.cloud.')
    ->group(function () {
        Route::get('/', [CloudController::class, 'uebersicht'])->name('index');
        Route::delete('/', [CloudController::class, 'loeschen'])->name('delete');
    });

// API für n8n
Route::middleware(['throttle:60,1', ApiToken::class])->group(function () {
    Route::post('api/kv/ideen', [IdeenApiController::class, 'store'])->name('kv.api.ideen');
    Route::get('api/kv/beitraege/{id}', [IdeenApiController::class, 'show'])->name('kv.api.beitraege.show');
    Route::patch('api/kv/beitraege/{id}', [IdeenApiController::class, 'update'])->name('kv.api.beitraege.update');
});

// Öffentlicher Nur-Lesen-Link zu einem Beitrag (ohne Login, ohne Session-Cookie)
Route::middleware(['throttle:60,1'])
    ->get('view/{token}', [OeffentlichController::class, 'zeigen'])
    ->where('token', '[A-Za-z0-9]{32,48}')
    ->name('kv.view');
