<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoriaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Categoria::query()->withCount('tours');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                    ->orWhere('descripcion', 'like', "%{$search}%");
            });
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

    public function show(Categoria $categoria): JsonResponse
    {
        $categoria->loadCount('tours');

        return response()->json(['data' => $categoria], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede crear categorías.');
        }

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120', 'unique:categorias,nombre'],
            'slug' => ['nullable', 'string', 'max:140', 'unique:categorias,slug'],
            'descripcion' => ['nullable', 'string'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['nombre']);

        $categoria = Categoria::create($data);

        return response()->json([
            'message' => 'Categoría creada correctamente.',
            'data' => $categoria,
        ], 201);
    }

    public function update(Request $request, Categoria $categoria): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede actualizar categorías.');
        }

        $data = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'max:120', 'unique:categorias,nombre,'.$categoria->id],
            'slug' => ['sometimes', 'nullable', 'string', 'max:140', 'unique:categorias,slug,'.$categoria->id],
            'descripcion' => ['sometimes', 'nullable', 'string'],
        ]);

        if (array_key_exists('nombre', $data) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['nombre']);
        }

        $categoria->update($data);

        return response()->json([
            'message' => 'Categoría actualizada correctamente.',
            'data' => $categoria->fresh(),
        ], 200);
    }

    public function destroy(Request $request, Categoria $categoria): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede eliminar categorías.');
        }

        $categoria->delete();

        return response()->json([
            'message' => 'Categoría eliminada correctamente.',
        ], 200);
    }
}
