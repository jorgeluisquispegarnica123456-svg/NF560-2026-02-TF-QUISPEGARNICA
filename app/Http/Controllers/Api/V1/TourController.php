<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use App\Services\TourApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class TourController extends Controller
{
    public function __construct(private readonly TourApiService $tourService)
    {
    }

    private function resolveAuthUser(Request $request)
    {
        $bearer = $request->bearerToken();
        if ($bearer) {
            $token = PersonalAccessToken::findToken($bearer);
            if ($token && $token->tokenable) {
                return $token->tokenable;
            }
        }

        return $request->user();
    }

    private function hasRoleName($user, array $roles): bool
    {
        if (! $user) {
            return false;
        }

        $roleIds = DB::table('roles')->whereIn('name', $roles)->pluck('id');
        if ($roleIds->isEmpty()) {
            return false;
        }

        return DB::table('model_has_roles')
            ->where('model_type', get_class($user))
            ->where('model_id', $user->id)
            ->whereIn('role_id', $roleIds)
            ->exists();
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->tourService->listTours($request), 200);
    }

    public function show(Tour $tour): JsonResponse
    {
        $tour->load(['categoria:id,nombre,slug', 'guia:id,name,email', 'servicios:id,nombre', 'resenas.user:id,name'])
            ->loadCount('resenas')
            ->loadAvg('resenas', 'calificacion')
            ->append('cupos_disponibles');

        return response()->json(['data' => $tour], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $this->hasRoleName($user, ['Admin', 'Guía'])) {
            return response()->json(['message' => 'Solo Admin o Guía pueden crear tours.'], 403);
        }

        $data = $request->validate([
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'guia_id' => ['nullable', 'integer', 'exists:users,id'],
            'titulo' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:tours,slug'],
            'descripcion' => ['required', 'string'],
            'precio' => ['required', 'numeric', 'min:0'],
            'duracion_horas' => ['required', 'integer', 'min:1'],
            'cupo_maximo' => ['required', 'integer', 'min:1'],
            'fecha_salida' => ['required', 'date'],
            'imagen' => ['nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
            'servicios' => ['sometimes', 'array'],
            'servicios.*.id' => ['required_with:servicios', 'integer', 'exists:servicios,id'],
            'servicios.*.precio_adicional' => ['nullable', 'numeric', 'min:0'],
            'servicios.*.obligatorio' => ['nullable', 'boolean'],
        ]);

        $tour = $this->tourService->createTour($data, (int) $user->id);

        return response()->json([
            'message' => 'Tour creado correctamente.',
            'data' => $tour,
        ], 201);
    }

    public function update(Request $request, Tour $tour): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $this->hasRoleName($user, ['Admin', 'Guía'])) {
            return response()->json(['message' => 'Solo Admin o Guía pueden actualizar tours.'], 403);
        }

        $data = $request->validate([
            'categoria_id' => ['sometimes', 'required', 'integer', 'exists:categorias,id'],
            'guia_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'titulo' => ['sometimes', 'required', 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:220', 'unique:tours,slug,'.$tour->id],
            'descripcion' => ['sometimes', 'required', 'string'],
            'precio' => ['sometimes', 'required', 'numeric', 'min:0'],
            'duracion_horas' => ['sometimes', 'required', 'integer', 'min:1'],
            'cupo_maximo' => ['sometimes', 'required', 'integer', 'min:1'],
            'fecha_salida' => ['sometimes', 'required', 'date'],
            'imagen' => ['sometimes', 'nullable', 'string', 'max:255'],
            'activo' => ['sometimes', 'boolean'],
            'servicios' => ['sometimes', 'array'],
            'servicios.*.id' => ['required_with:servicios', 'integer', 'exists:servicios,id'],
            'servicios.*.precio_adicional' => ['nullable', 'numeric', 'min:0'],
            'servicios.*.obligatorio' => ['nullable', 'boolean'],
        ]);

        $updated = $this->tourService->updateTour($tour, $data);

        return response()->json([
            'message' => 'Tour actualizado correctamente.',
            'data' => $updated,
        ], 200);
    }

    public function uploadImage(Request $request, Tour $tour): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $this->hasRoleName($user, ['Admin', 'Guía'])) {
            return response()->json(['message' => 'Solo Admin o Guía pueden subir imágenes.'], 403);
        }

        $request->validate([
            'imagen' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $uploaded = $this->tourService->uploadTourImage($tour, $request->file('imagen'));

        return response()->json([
            'message' => 'Imagen del tour subida correctamente.',
            'data' => $uploaded,
        ], 201);
    }

    public function destroy(Request $request, Tour $tour): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if (! $this->hasRoleName($user, ['Admin'])) {
            return response()->json(['message' => 'Solo Admin puede eliminar tours.'], 403);
        }

        $tour->delete();

        return response()->json([
            'message' => 'Tour eliminado correctamente.',
        ], 200);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        if (! $this->hasRoleName($user, ['Admin'])) {
            return response()->json(['message' => 'Solo Admin puede restaurar tours.'], 403);
        }

        $tour = Tour::withTrashed()->findOrFail($id);
        $tour->restore();
        $tour->append('cupos_disponibles');

        return response()->json([
            'message' => 'Tour restaurado correctamente.',
            'data' => $tour,
        ], 200);
    }
}
