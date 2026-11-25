<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('/facilities', 'pages::facilities.index')->name('facilities.index');
    Route::livewire('/categories', 'pages::categories.index')->name('categories.index');

    Route::livewire('/bookings', 'pages::bookings.index')
        ->name('bookings.index');

    Route::livewire('/maintenance', 'pages::maintenance.index')
        ->name('maintenance.index');
});

require __DIR__.'/settings.php';
