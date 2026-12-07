<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tour>
 */
class TourFactory extends Factory
{
    protected $model = Tour::class;

    public function definition(): array
    {
        $titulo = fake()->randomElement([
            'Recorrido Nocturno Calles Coloniales',
            'Mirador de San Pedro y Leyendas',
            'Ruta de la Plata y Ingenios Históricos',
            'Excursión Salar y Altiplano Potosino',
            'Tour Casa de la Moneda y Museos',
            'Caminata Quebrada de Potosí',
            'Visita Templos Barrocos de la Villa Imperial',
            'Expedición Cerro Rico Alta Montaña',
        ]) . ' #' . fake()->unique()->numberBetween(100, 9999);

        $guiaId = User::role('Guía')->inRandomOrder()->value('id')
            ?? User::inRandomOrder()->value('id');

        $categoriaId = Categoria::inRandomOrder()->value('id');

        return [
            'categoria_id' => $categoriaId,
            'guia_id' => $guiaId,
            'titulo' => $titulo,
            'slug' => Str::slug($titulo),
            'descripcion' => fake()->paragraph(),
            'precio' => fake()->randomFloat(2, 50, 350),
            'duracion_horas' => fake()->numberBetween(2, 10),
            'cupo_maximo' => fake()->numberBetween(8, 25),
            'fecha_salida' => now()->addDays(fake()->numberBetween(1, 60))->setTime(fake()->numberBetween(7, 16), 0),
            'imagen' => null,
            'activo' => true,
        ];
    }
}