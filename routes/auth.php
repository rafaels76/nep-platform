<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware('guest')->group(function () {
    Volt::route('login', 'pages.auth.login')
        ->name('login');

    // Registro público exclusivo para freelancers. La vinculación con empresas
    // y la asignación de roles siguen haciéndose desde el formulario interno.
    Volt::route('register', 'pages.auth.register')
        ->name('register');

    // Registro público de empresas: crea la empresa, su usuario principal y
    // le asigna el rol "empresa". Los roles de la empresa se provisionan igual
    // que en el formulario interno de administración.
    Volt::route('registro-empresa', 'pages.auth.register-company')
        ->name('register.company');

    Volt::route('forgot-password', 'pages.auth.forgot-password')
        ->name('password.request');

    Volt::route('reset-password/{token}', 'pages.auth.reset-password')
        ->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Volt::route('verify-email', 'pages.auth.verify-email')
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Volt::route('confirm-password', 'pages.auth.confirm-password')
        ->name('password.confirm');
});
