<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServicioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Servicio::query()->withCount('tours');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('nombre', 'like', "%{$search}%");
        }

        $sortBy = in_array($request->get('sort_by'), ['id', 'nombre', 'created_at'], true)
            ? $request->get('sort_by')
            : 'id';
        $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);

        return response()->json(
            $query->orderBy($sortBy, $sortDir)->paginate($perPage),
            200
        );
    }

    public function show(Servicio $servicio): JsonResponse
    {
        $servicio->loadCount('tours');

        return response()->json(['data' => $servicio], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede crear servicios.');
        }

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'unique:servicios,nombre'],
        ]);

        $servicio = Servicio::create($data);

        return response()->json([
            'message' => 'Servicio creado correctamente.',
            'data' => $servicio,
        ], 201);
    }

    public function update(Request $request, Servicio $servicio): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede actualizar servicios.');
        }

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'unique:servicios,nombre,'.$servicio->id],
        ]);

        $servicio->update($data);

        return response()->json([
            'message' => 'Servicio actualizado correctamente.',
            'data' => $servicio->fresh(),
        ], 200);
    }

    public function destroy(Request $request, Servicio $servicio): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede eliminar servicios.');
        }

        $servicio->delete();

        return response()->json([
            'message' => 'Servicio eliminado correctamente.',
        ], 200);
    }
}
