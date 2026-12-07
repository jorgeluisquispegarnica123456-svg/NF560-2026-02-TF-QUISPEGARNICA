<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Resena;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\Tour;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TourApiService
{
    public function listTours(Request $request): LengthAwarePaginator
    {
        $query = Tour::query()
            ->with(['categoria:id,nombre,slug', 'guia:id,name,email', 'servicios:id,nombre'])
            ->withCount('resenas')
            ->withAvg('resenas', 'calificacion');

        $search = $request->get('q', $request->get('search'));
        if (! empty($search)) {
            $term = (string) $search;
            $query->where(function ($q) use ($term) {
                $q->where('titulo', 'like', "%{$term}%")
                    ->orWhere('descripcion', 'like', "%{$term}%");
            });
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', (int) $request->get('categoria_id'));
        }

        if ($request->filled('guia_id')) {
            $query->where('guia_id', (int) $request->get('guia_id'));
        }

        if ($request->filled('activo')) {
            $activo = filter_var($request->get('activo'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($activo !== null) {
                $query->where('activo', $activo);
            }
        }

        if ($request->filled('precio_min')) {
            $query->where('precio', '>=', (float) $request->get('precio_min'));
        }

        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', (float) $request->get('precio_max'));
        }

        $allowedSorts = [
            'id' => 'id',
            'titulo' => 'titulo',
            'precio' => 'precio',
            'duracion_horas' => 'duracion_horas',
            'fecha' => 'fecha_salida',
            'fecha_salida' => 'fecha_salida',
            'created_at' => 'created_at',
        ];

        $sortRaw = (string) $request->get('sort', '');
        if ($sortRaw !== '') {
            $desc = str_starts_with($sortRaw, '-');
            $key = ltrim($sortRaw, '-');
            $sortBy = $allowedSorts[$key] ?? 'id';
            $sortDir = $desc ? 'desc' : 'asc';
        } else {
            $key = (string) $request->get('sort_by', 'id');
            $sortBy = $allowedSorts[$key] ?? 'id';
            $sortDir = $request->get('sort_dir') === 'desc' ? 'desc' : 'asc';
        }

        $perPage = min(max((int) $request->get('per_page', 15), 1), 100);

        $paginator = $query->orderBy($sortBy, $sortDir)->paginate($perPage);
        $paginator->getCollection()->transform(function (Tour $tour) {
            $tour->append('cupos_disponibles');
            return $tour;
        });

        return $paginator;
    }

    public function createTour(array $data, int $defaultGuiaId): Tour
    {
        return DB::transaction(function () use ($data, $defaultGuiaId) {
            $payload = $data;
            unset($payload['servicios']);
            $payload['slug'] = $payload['slug'] ?? Str::slug($payload['titulo']).'-'.Str::lower(Str::random(5));
            $payload['guia_id'] = $payload['guia_id'] ?? $defaultGuiaId;
            $payload['activo'] = $payload['activo'] ?? true;

            $tour = Tour::create($payload);

            if (! empty($data['servicios'])) {
                $tour->servicios()->sync($this->mapServiciosPivot($data['servicios']));
            }

            Cache::forget('api.v1.admin.stats');

            return $tour->load(['categoria:id,nombre,slug', 'guia:id,name,email', 'servicios:id,nombre'])
                ->append('cupos_disponibles');
        });
    }

    public function updateTour(Tour $tour, array $data): Tour
    {
        return DB::transaction(function () use ($tour, $data) {
            $payload = $data;
            unset($payload['servicios']);

            if (array_key_exists('titulo', $payload) && empty($payload['slug'])) {
                $payload['slug'] = Str::slug($payload['titulo']).'-'.$tour->id;
            }

            $tour->update($payload);

            if (array_key_exists('servicios', $data)) {
                $tour->servicios()->sync($this->mapServiciosPivot($data['servicios']));
            }

            Cache::forget('api.v1.admin.stats');

            return $tour->load(['categoria:id,nombre,slug', 'guia:id,name,email', 'servicios:id,nombre'])
                ->append('cupos_disponibles');
        });
    }

    public function uploadTourImage(Tour $tour, UploadedFile $file): array
    {
        $path = $file->store('tours', 'public');
        $tour->update(['imagen' => $path]);
        Cache::forget('api.v1.admin.stats');

        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ];
    }

    public function stats(): array
    {
        return Cache::remember('api.v1.admin.stats', 60, function () {
            $reservasActivas = Reserva::whereIn('estado', ['pendiente', 'confirmada'])->count();
            $ingresosEstimados = Reserva::query()
                ->join('tours', 'reservas.tour_id', '=', 'tours.id')
                ->whereIn('reservas.estado', ['pendiente', 'confirmada'])
                ->selectRaw('COALESCE(SUM(reservas.cantidad_personas * tours.precio), 0) as total')
                ->value('total');

            return [
                'total_tours' => Tour::count(),
                'tours_activos' => Tour::where('activo', true)->count(),
                'total_categorias' => Categoria::count(),
                'total_servicios' => Servicio::count(),
                'total_reservas' => Reserva::count(),
                'reservas_activas' => $reservasActivas,
                'total_resenas' => Resena::count(),
                'calificacion_promedio' => round((float) Resena::avg('calificacion'), 2),
                'ingresos_estimados_bs' => round((float) $ingresosEstimados, 2),
            ];
        });
    }

    private function mapServiciosPivot(array $servicios): array
    {
        $pivotData = [];
        foreach ($servicios as $srv) {
            $pivotData[$srv['id']] = [
                'precio_adicional' => $srv['precio_adicional'] ?? 0,
                'obligatorio' => $srv['obligatorio'] ?? false,
            ];
        }

        return $pivotData;
    }
}
