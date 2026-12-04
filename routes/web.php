<?php

use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', Dashboard::class);

// Lista de compras (JSON)
Route::get('/api/compras', [\App\Http\Controllers\ListaComprasController::class, 'index']);
Route::post('/api/compras', [\App\Http\Controllers\ListaComprasController::class, 'store']);
Route::patch('/api/compras/{listaCompra}/toggle', [\App\Http\Controllers\ListaComprasController::class, 'toggle']);
Route::delete('/api/compras/limpiar-comprados', [\App\Http\Controllers\ListaComprasController::class, 'limpiarComprados']);
Route::delete('/api/compras/{listaCompra}', [\App\Http\Controllers\ListaComprasController::class, 'destroy']);

// Peajes (JSON)
Route::get('/api/peajes', [\App\Http\Controllers\PeajesController::class, 'index']);
Route::post('/api/peajes', [\App\Http\Controllers\PeajesController::class, 'store']);
Route::delete('/api/peajes/{peaje}', [\App\Http\Controllers\PeajesController::class, 'destroy']);
