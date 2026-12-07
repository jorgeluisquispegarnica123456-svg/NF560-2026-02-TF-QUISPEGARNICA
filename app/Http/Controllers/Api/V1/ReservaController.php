<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Models\Tour;
use App\Services\ReservaApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaController extends Controller
{
    public function __construct(private readonly ReservaApiService $reservaService)
    {
    }

    public function index(Request $request, ?Tour $tour = null): JsonResponse
    {
        $this->authorize('viewAny', Reserva::class);

        $user = $request->user();
        $query = Reserva::query()->with(['tour:id,titulo,precio,fecha_salida', 'user:id,name,email']);

        if ($tour !== null) {
            $query->where('tour_id', $tour->id);
        } elseif ($request->filled('tour_id')) {
            $query->where('tour_id', (int) $request->get('tour_id'));
        }

        if (! $user->hasAnyRole(['Admin', 'Guía'], 'web')) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->get('user_id'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        $sortBy = in_array($request->get('sort_by'), ['id', 'cantidad_personas', 'estado', 'created_at'], true)
            ? $request->get('sort_by')
            : 'id';
        $sortDir = $request->get('sort_dir') === 'asc' ? 'asc' : 'desc';

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);

        return response()->json(
            $query->orderBy($sortBy, $sortDir)->paginate($perPage),
            200
        );
    }

    public function show(Reserva $reserva): JsonResponse
    {
        $this->authorize('view', $reserva);

        $reserva->load(['tour:id,titulo,precio,fecha_salida', 'user:id,name,email']);

        return response()->json(['data' => $reserva], 200);
    }

    public function store(Request $request, ?Tour $tour = null): JsonResponse
    {
        $this->authorize('create', Reserva::class);

        $data = $request->validate([
            'tour_id' => [$tour ? 'nullable' : 'required', 'integer', 'exists:tours,id'],
            'cantidad_personas' => ['required', 'integer', 'min:1'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $data['tour_id'] = $tour?->id ?? (int) $data['tour_id'];

        $result = $this->reservaService->createReserva((int) $request->user()->id, $data);

        return response()->json([
            'message' => 'Reserva creada correctamente.',
            'data' => $result['reserva'],
            'total_estimado_bs' => $result['total_estimado_bs'],
        ], 201);
    }

    public function confirmar(Reserva $reserva): JsonResponse
    {
        $this->authorize('update', $reserva);

        $confirmada = $this->reservaService->confirmarReserva($reserva);

        return response()->json([
            'message' => 'Reserva confirmada correctamente.',
            'data' => $confirmada,
        ], 200);
    }

    public function update(Request $request, Reserva $reserva): JsonResponse
    {
        $this->authorize('update', $reserva);

        $data = $request->validate([
            'cantidad_personas' => ['sometimes', 'required', 'integer', 'min:1'],
            'estado' => ['sometimes', 'required', 'string', 'in:pendiente,confirmada,cancelada'],
            'observacion' => ['sometimes', 'nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $reserva, $request) {
            $tour = Tour::lockForUpdate()->findOrFail($reserva->tour_id);
            $nuevaCantidad = $data['cantidad_personas'] ?? $reserva->cantidad_personas;
            $nuevoEstado = $data['estado'] ?? $reserva->estado;

            if (! $request->user()->hasAnyRole(['Admin', 'Guía'], 'web') && isset($data['estado'])) {
                if ($data['estado'] !== 'cancelada') {
                    throw ValidationException::withMessages([
                        'estado' => ['Solo un Administrador o Guía puede confirmar o cambiar este estado.'],
                    ]);
                }
            }

            if (in_array($nuevoEstado, ['pendiente', 'confirmada'], true)) {
                $ocupadosOtros = Reserva::where('tour_id', $tour->id)
                    ->where('id', '!=', $reserva->id)
                    ->whereIn('estado', ['pendiente', 'confirmada'])
                    ->sum('cantidad_personas');

                $disponibles = $tour->cupo_maximo - $ocupadosOtros;

                if ($nuevaCantidad > $disponibles) {
                    throw ValidationException::withMessages([
                        'cantidad_personas' => ["Cupo insuficiente para actualizar. Disponibles: {$disponibles}."],
                    ]);
                }
            }

            $reserva->update([
                'cantidad_personas' => $nuevaCantidad,
                'estado' => $nuevoEstado,
                'observacion' => array_key_exists('observacion', $data) ? $data['observacion'] : $reserva->observacion,
            ]);
        });

        $reserva->load(['tour:id,titulo,precio,fecha_salida', 'user:id,name,email']);

        return response()->json([
            'message' => 'Reserva actualizada correctamente.',
            'data' => $reserva,
        ], 200);
    }

    public function destroy(Reserva $reserva): JsonResponse
    {
        $this->authorize('delete', $reserva);

        $reserva->delete();

        return response()->json([
            'message' => 'Reserva eliminada correctamente.',
        ], 200);
    }
}
