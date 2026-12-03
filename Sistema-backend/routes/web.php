<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DocumentoValidacionController;

Route::get('/verificar-documento/{hash}', [DocumentoValidacionController::class, 'verificar'])->name('documento.verificar');

// Página informativa: la aplicación web vive en el frontend. Cualquier otra ruta responde 404.
Route::get('/', fn () => view('welcome'));
