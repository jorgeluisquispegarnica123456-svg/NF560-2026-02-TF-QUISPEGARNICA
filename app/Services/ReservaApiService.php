<?php

namespace App\Services;

use App\Models\Reserva;
use App\Models\Tour;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaApiService
{
    public function createReserva(int $userId, array $data): array
    {
        return DB::transaction(function () use ($userId, $data) {
            $tour = Tour::with('servicios')->lockForUpdate()->findOrFail($data['tour_id']);

            $ocupados = Reserva::where('tour_id', $tour->id)
                ->whereIn('estado', ['pendiente', 'confirmada'])
                ->sum('cantidad_personas');

            $disponibles = $tour->cupo_maximo - $ocupados;

            if ($data['cantidad_personas'] > $disponibles) {
                throw ValidationException::withMessages([
                    'cantidad_personas' => ["No hay cupos suficientes. Disponibles: {$disponibles}."],
                ]);
            }

            $reserva = Reserva::create([
                'user_id' => $userId,
                'tour_id' => $tour->id,
                'cantidad_personas' => $data['cantidad_personas'],
                'estado' => 'pendiente',
                'observacion' => $data['observacion'] ?? null,
            ]);

            $extrasPorPersona = (float) $tour->servicios->sum(fn ($s) => (float) ($s->pivot->precio_adicional ?? 0));
            $totalEstimado = ((float) $tour->precio + $extrasPorPersona) * (int) $data['cantidad_personas'];

            Cache::forget('api.v1.admin.stats');

            return [
                'reserva' => $reserva->load(['tour:id,titulo,precio,fecha_salida', 'user:id,name,email']),
                'total_estimado_bs' => round($totalEstimado, 2),
            ];
        });
    }

    public function confirmarReserva(Reserva $reserva): Reserva
    {
        return DB::transaction(function () use ($reserva) {
            $tour = Tour::lockForUpdate()->findOrFail($reserva->tour_id);

            if ($reserva->estado === 'cancelada') {
                $ocupadosOtros = Reserva::where('tour_id', $tour->id)
                    ->where('id', '!=', $reserva->id)
                    ->whereIn('estado', ['pendiente', 'confirmada'])
                    ->sum('cantidad_personas');

                $disponibles = $tour->cupo_maximo - $ocupadosOtros;

                if ($reserva->cantidad_personas > $disponibles) {
                    throw ValidationException::withMessages([
                        'estado' => ["No hay cupos disponibles para confirmar esta reserva. Disponibles: {$disponibles}."],
                    ]);
                }
            }

            $reserva->update(['estado' => 'confirmada']);
            Cache::forget('api.v1.admin.stats');

            return $reserva->fresh()->load(['tour:id,titulo,precio,fecha_salida', 'user:id,name,email']);
        });
    }
}
