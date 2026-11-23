<?php

use Illuminate\Support\Facades\Route;

// use App\Livewire\Bookings;
// use App\Livewire\Categories;
// use App\Livewire\Facilities;
// use App\Livewire\Maintenance;

Route::livewire('/facilities', 'pages::facilities.index')->name('facilities.index');
Route::livewire('/categories', 'pages::categories.index')->name('categories.index');

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('/bookings', 'pages::bookings.index')
        ->name('bookings.index');

    Route::livewire('/maintenance', 'pages::maintenance.index')
        ->name('maintenance.index');
});

require __DIR__.'/settings.php';
