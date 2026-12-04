<?php

namespace App\Http\Controllers;

use App\Models\Peaje;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeajesController extends Controller
{
    public function index(): JsonResponse
    {
        $peajes = Peaje::orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return response()->json($peajes);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre'  => ['required', 'string', 'max:255'],
            'fecha'   => ['required', 'date'],
            'importe' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $peaje = Peaje::create([
            'nombre'  => trim($data['nombre']),
            'fecha'   => $data['fecha'],
            'importe' => $data['importe'],
        ]);

        return response()->json($peaje, 201);
    }

    public function destroy(Peaje $peaje): JsonResponse
    {
        $peaje->delete();

        return response()->json(['ok' => true]);
    }
}
