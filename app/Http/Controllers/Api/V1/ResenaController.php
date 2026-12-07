<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Resena;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class ResenaController extends Controller
{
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

    private function isAdminUser($user): bool
    {
        if (! $user) {
            return false;
        }

        $adminRoleIds = DB::table('roles')->where('name', 'Admin')->pluck('id');
        if ($adminRoleIds->isEmpty()) {
            return false;
        }

        return DB::table('model_has_roles')
            ->where('model_type', get_class($user))
            ->where('model_id', $user->id)
            ->whereIn('role_id', $adminRoleIds)
            ->exists();
    }

    public function index(Request $request): JsonResponse
    {
        $query = Resena::query()->with(['tour:id,titulo', 'user:id,name']);

        if ($request->filled('tour_id')) {
            $query->where('tour_id', (int) $request->get('tour_id'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->get('user_id'));
        }

        if ($request->filled('calificacion')) {
            $query->where('calificacion', (int) $request->get('calificacion'));
        }

        $sortBy = in_array($request->get('sort_by'), ['id', 'calificacion', 'created_at'], true)
            ? $request->get('sort_by')
            : 'id';
        $sortDir = $request->get('sort_dir') === 'asc' ? 'asc' : 'desc';

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);

        return response()->json(
            $query->orderBy($sortBy, $sortDir)->paginate($perPage),
            200
        );
    }

    public function show(Resena $resena): JsonResponse
    {
        $resena->load(['tour:id,titulo', 'user:id,name']);

        return response()->json(['data' => $resena], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->resolveAuthUser($request);

        $data = $request->validate([
            'tour_id' => ['required', 'integer', 'exists:tours,id'],
            'calificacion' => ['required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['required', 'string', 'max:1000'],
        ]);

        $resena = Resena::create([
            'user_id' => $user->id,
            'tour_id' => $data['tour_id'],
            'calificacion' => $data['calificacion'],
            'comentario' => $data['comentario'],
        ]);

        $resena->load(['tour:id,titulo', 'user:id,name']);

        return response()->json([
            'message' => 'Reseña creada correctamente.',
            'data' => $resena,
        ], 201);
    }

    public function update(Request $request, Resena $resena): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $isOwner = (int) $resena->user_id === (int) $user->id;

        if (! $this->isAdminUser($user) && ! $isOwner) {
            return response()->json(['message' => 'No tienes permiso para editar esta reseña.'], 403);
        }

        $data = $request->validate([
            'calificacion' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'comentario' => ['sometimes', 'required', 'string', 'max:1000'],
        ]);

        $resena->update($data);
        $resena->load(['tour:id,titulo', 'user:id,name']);

        return response()->json([
            'message' => 'Reseña actualizada correctamente.',
            'data' => $resena,
        ], 200);
    }

    public function destroy(Request $request, Resena $resena): JsonResponse
    {
        $user = $this->resolveAuthUser($request);
        if (! $user) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $isOwner = (int) $resena->user_id === (int) $user->id;

        if (! $this->isAdminUser($user) && ! $isOwner) {
            return response()->json(['message' => 'No tienes permiso para eliminar esta reseña.'], 403);
        }

        $resena->delete();

        return response()->json([
            'message' => 'Reseña eliminada correctamente.',
        ], 200);
    }
}
