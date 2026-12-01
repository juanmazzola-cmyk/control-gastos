<?php

namespace App\Http\Controllers;

use App\Models\ListaCompra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListaComprasController extends Controller
{
    public function index(): JsonResponse
    {
        $items = ListaCompra::orderBy('comprado')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
        ]);

        $item = ListaCompra::create([
            'nombre'   => trim($data['nombre']),
            'comprado' => false,
        ]);

        return response()->json($item, 201);
    }

    public function toggle(ListaCompra $listaCompra): JsonResponse
    {
        $listaCompra->update(['comprado' => ! $listaCompra->comprado]);

        return response()->json($listaCompra);
    }

    public function destroy(ListaCompra $listaCompra): JsonResponse
    {
        $listaCompra->delete();

        return response()->json(['ok' => true]);
    }

    public function limpiarComprados(): JsonResponse
    {
        $eliminados = ListaCompra::where('comprado', true)->delete();

        return response()->json(['ok' => true, 'eliminados' => $eliminados]);
    }
}
