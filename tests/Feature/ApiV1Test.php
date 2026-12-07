<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Reserva;
use App\Models\Servicio;
use App\Models\Tour;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;
    private User $guiaUser;
    private User $turistaUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->adminUser = User::firstOrCreate(
            ['email' => 'admin@turipotosi.bo'],
            ['name' => 'Admin TuriPotosi', 'password' => Hash::make('Password123!')]
        );
        $this->adminUser->syncRoles(['Admin']);

        $this->guiaUser = User::firstOrCreate(
            ['email' => 'guia@turipotosi.bo'],
            ['name' => 'Guia Potosi', 'password' => Hash::make('Password123!')]
        );
        $this->guiaUser->syncRoles(['Guía']);

        $this->turistaUser = User::firstOrCreate(
            ['email' => 'turista@turipotosi.bo'],
            ['name' => 'Turista Demo', 'password' => Hash::make('Password123!')]
        );
        $this->turistaUser->syncRoles(['Turista']);
    }

    private function makeTour(array $overrides = []): Tour
    {
        $categoria = $overrides['categoria'] ?? Categoria::firstOrCreate(
            ['slug' => 'mineria-historia'],
            ['nombre' => 'Minería e Historia', 'descripcion' => 'Recorridos históricos en Potosí']
        );

        $guia = $overrides['guia'] ?? $this->guiaUser;

        return Tour::create(array_merge([
            'categoria_id' => $categoria->id,
            'guia_id' => $guia->id,
            'titulo' => 'Expedición Cerro Rico',
            'slug' => 'expedicion-cerro-rico-'.uniqid(),
            'descripcion' => 'Tour guiado por galerías mineras de Potosí',
            'precio' => 150.00,
            'duracion_horas' => 4,
            'cupo_maximo' => 10,
            'fecha_salida' => now()->addDays(2),
            'activo' => true,
        ], $overrides));
    }

    public function test_01_register_creates_turista_and_returns_token(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Carlos Mamani',
            'email' => 'carlos@turipotosi.bo',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);

        $res->assertStatus(201)
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'email', 'roles']])
            ->assertJsonPath('user.email', 'carlos@turipotosi.bo');
    }

    public function test_02_register_validation_returns_422(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'correo-invalido',
            'password' => '123',
        ])->assertStatus(422);
    }

    public function test_03_login_me_and_logout_flow(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'turista@turipotosi.bo',
            'password' => 'Password123!',
        ])->assertStatus(200);

        $token = $login->json('token');

        $this->getJson('/api/v1/auth/me', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200)
            ->assertJsonPath('user.email', 'turista@turipotosi.bo');

        $this->postJson('/api/v1/auth/logout', [], [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200);
    }

    public function test_04_login_rate_limit_returns_429_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'noexiste@turipotosi.bo',
                'password' => 'wrongpass',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'noexiste@turipotosi.bo',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }

    public function test_05_protected_route_without_token_returns_401(): void
    {
        $this->getJson('/api/v1/reservas')->assertStatus(401);
        $this->getJson('/api/v1/admin/stats')->assertStatus(401);
    }

    public function test_06_non_admin_cannot_access_admin_stats_returns_403(): void
    {
        $token = $this->turistaUser->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/admin/stats', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(403);
    }

    public function test_07_admin_can_access_admin_stats(): void
    {
        $this->makeTour();
        Cache::forget('api.v1.admin.stats');

        $token = $this->adminUser->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/admin/stats', [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200)
            ->assertJsonStructure(['data' => ['total_tours', 'total_reservas', 'ingresos_estimados_bs']]);
    }

    public function test_08_non_admin_cannot_create_categoria_returns_403(): void
    {
        $token = $this->turistaUser->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/categorias', [
            'nombre' => 'Gastronomía',
            'descripcion' => 'Comida típica potosina',
        ], [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(403);
    }

    public function test_09_admin_can_crud_categoria_and_servicio(): void
    {
        $token = $this->adminUser->createToken('test')->plainTextToken;

        $catRes = $this->postJson('/api/v1/categorias', [
            'nombre' => 'Arquitectura Colonial',
            'descripcion' => 'Iglesias y casonas históricas',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(201);

        $catId = $catRes->json('data.id');

        $this->getJson("/api/v1/categorias/{$catId}")->assertStatus(200);

        $this->putJson("/api/v1/categorias/{$catId}", [
            'nombre' => 'Arquitectura Virreinal',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(200);

        $this->deleteJson("/api/v1/categorias/{$catId}", [], [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200);

        $srvRes = $this->postJson('/api/v1/servicios', [
            'nombre' => 'Linterna y Casco',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(201);

        $srvId = $srvRes->json('data.id');

        $this->patchJson("/api/v1/servicios/{$srvId}", [
            'nombre' => 'Equipo Completo de Mina',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(200);

        $this->deleteJson("/api/v1/servicios/{$srvId}", [], [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200);
    }

    public function test_10_tours_query_search_and_sort_minus_fecha(): void
    {
        $this->makeTour([
            'titulo' => 'Casa Nacional de Moneda',
            'precio' => 80,
            'fecha_salida' => now()->addDays(1),
        ]);
        $this->makeTour([
            'titulo' => 'Lagunas Kari Kari',
            'precio' => 200,
            'fecha_salida' => now()->addDays(5),
        ]);

        $res = $this->getJson('/api/v1/tours?q=Kari&sort=-fecha&per_page=5');

        $res->assertStatus(200)
            ->assertJsonPath('per_page', 5)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Lagunas Kari Kari');
    }

    public function test_11_tour_not_found_returns_404(): void
    {
        $this->getJson('/api/v1/tours/999999')->assertStatus(404);
    }

    public function test_12_guia_can_create_update_and_admin_can_soft_delete_and_restore_tour(): void
    {
        $cat = Categoria::create([
            'nombre' => 'Aventura Altura',
            'slug' => 'aventura-altura',
            'descripcion' => 'Rutas de altura',
        ]);
        $srv = Servicio::create(['nombre' => 'Transporte Privado']);

        $guiaToken = $this->guiaUser->createToken('test')->plainTextToken;

        $created = $this->postJson('/api/v1/tours', [
            'categoria_id' => $cat->id,
            'titulo' => 'Salar desde Potosí',
            'descripcion' => 'Salida turística',
            'precio' => 350.00,
            'duracion_horas' => 8,
            'cupo_maximo' => 12,
            'fecha_salida' => now()->addDays(4)->toDateTimeString(),
            'servicios' => [
                ['id' => $srv->id, 'precio_adicional' => 50, 'obligatorio' => false],
            ],
        ], ['Authorization' => "Bearer {$guiaToken}"])->assertStatus(201);

        $tourId = $created->json('data.id');

        $this->patchJson("/api/v1/tours/{$tourId}", [
            'precio' => 380.00,
        ], ['Authorization' => "Bearer {$guiaToken}"])->assertStatus(200);

        $adminToken = $this->adminUser->createToken('test')->plainTextToken;

        $this->deleteJson("/api/v1/tours/{$tourId}", [], [
            'Authorization' => "Bearer {$adminToken}",
        ])->assertStatus(200);

        $this->assertSoftDeleted('tours', ['id' => $tourId]);

        $this->postJson("/api/v1/tours/{$tourId}/restore", [], [
            'Authorization' => "Bearer {$adminToken}",
        ])->assertStatus(200);

        $this->assertDatabaseHas('tours', ['id' => $tourId, 'deleted_at' => null]);
    }

    public function test_13_upload_tour_image_validates_and_returns_url(): void
    {
        Storage::fake('public');
        $tour = $this->makeTour();
        $token = $this->guiaUser->createToken('test')->plainTextToken;

        $this->postJson("/api/v1/tours/{$tour->id}/imagen", [
            'imagen' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(422);

        $res = $this->postJson("/api/v1/tours/{$tour->id}/imagen", [
            'imagen' => UploadedFile::fake()->create('cerro.jpg', 120, 'image/jpeg'),
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(201);

        $this->assertNotEmpty($res->json('data.url'));
    }

    public function test_14_nested_tour_reservas_create_and_calculate_total(): void
    {
        $srv = Servicio::create(['nombre' => 'Guía Especializado']);
        $tour = $this->makeTour(['precio' => 100.00, 'cupo_maximo' => 10]);
        $tour->servicios()->attach($srv->id, ['precio_adicional' => 25.00, 'obligatorio' => true]);

        $token = $this->turistaUser->createToken('test')->plainTextToken;

        $res = $this->postJson("/api/v1/tours/{$tour->id}/reservas", [
            'cantidad_personas' => 2,
            'observacion' => 'Puntuales en plaza',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(201);

        $this->assertEquals(250.0, (float) $res->json('total_estimado_bs'));

        $this->getJson("/api/v1/tours/{$tour->id}/reservas", [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_15_reserva_policy_blocks_other_user_and_checks_cupos(): void
    {
        $tour = $this->makeTour(['cupo_maximo' => 4]);
        $turista2 = User::factory()->create();
        $turista2->syncRoles(['Turista']);

        $reserva = Reserva::create([
            'user_id' => $this->turistaUser->id,
            'tour_id' => $tour->id,
            'cantidad_personas' => 3,
            'estado' => 'confirmada',
        ]);

        $token2 = $turista2->createToken('test')->plainTextToken;

        $this->getJson("/api/v1/reservas/{$reserva->id}", [
            'Authorization' => "Bearer {$token2}",
        ])->assertStatus(403);

        $this->postJson('/api/v1/reservas', [
            'tour_id' => $tour->id,
            'cantidad_personas' => 2,
        ], ['Authorization' => "Bearer {$token2}"])->assertStatus(422);
    }

    public function test_16_guia_can_confirm_reserva_transactional(): void
    {
        $tour = $this->makeTour(['cupo_maximo' => 8]);
        $reserva = Reserva::create([
            'user_id' => $this->turistaUser->id,
            'tour_id' => $tour->id,
            'cantidad_personas' => 2,
            'estado' => 'pendiente',
        ]);

        $guiaToken = $this->guiaUser->createToken('test')->plainTextToken;

        $this->postJson("/api/v1/reservas/{$reserva->id}/confirmar", [], [
            'Authorization' => "Bearer {$guiaToken}",
        ])->assertStatus(200)
            ->assertJsonPath('data.estado', 'confirmada');
    }

    public function test_17_turista_can_update_and_soft_delete_own_reserva(): void
    {
        $tour = $this->makeTour(['cupo_maximo' => 10]);
        $token = $this->turistaUser->createToken('test')->plainTextToken;

        $created = $this->postJson('/api/v1/reservas', [
            'tour_id' => $tour->id,
            'cantidad_personas' => 2,
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(201);

        $reservaId = $created->json('data.id');

        $this->patchJson("/api/v1/reservas/{$reservaId}", [
            'cantidad_personas' => 3,
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(200);

        $this->deleteJson("/api/v1/reservas/{$reservaId}", [], [
            'Authorization' => "Bearer {$token}",
        ])->assertStatus(200);

        $this->assertSoftDeleted('reservas', ['id' => $reservaId]);
    }

    public function test_18_resena_crud_and_policy_blocks_other_user_update(): void
    {
        $tour = $this->makeTour();
        $turista2 = User::factory()->create();
        $turista2->syncRoles(['Turista']);

        $token1 = $this->turistaUser->createToken('test')->plainTextToken;
        $token2 = $turista2->createToken('test')->plainTextToken;

        $created = $this->postJson('/api/v1/resenas', [
            'tour_id' => $tour->id,
            'calificacion' => 5,
            'comentario' => 'Muy buen recorrido en Potosí',
        ], ['Authorization' => "Bearer {$token1}"])->assertStatus(201);

        $resenaId = $created->json('data.id');

        $this->getJson('/api/v1/resenas')->assertStatus(200);
        $this->getJson("/api/v1/resenas/{$resenaId}")->assertStatus(200);

        $this->putJson("/api/v1/resenas/{$resenaId}", [
            'calificacion' => 2,
            'comentario' => 'Intento de edición ajena',
        ], ['Authorization' => "Bearer {$token2}"])->assertStatus(403);

        $this->putJson("/api/v1/resenas/{$resenaId}", [
            'calificacion' => 4,
            'comentario' => 'Actualizado por el autor',
        ], ['Authorization' => "Bearer {$token1}"])->assertStatus(200);

        $this->deleteJson("/api/v1/resenas/{$resenaId}", [], [
            'Authorization' => "Bearer {$token1}",
        ])->assertStatus(200);

        $this->assertSoftDeleted('resenas', ['id' => $resenaId]);
    }

    public function test_19_resena_invalid_calificacion_returns_422(): void
    {
        $tour = $this->makeTour();
        $token = $this->turistaUser->createToken('test')->plainTextToken;

        $this->postJson('/api/v1/resenas', [
            'tour_id' => $tour->id,
            'calificacion' => 10,
            'comentario' => 'Fuera de rango',
        ], ['Authorization' => "Bearer {$token}"])->assertStatus(422);
    }

    public function test_20_tours_index_filters_by_categoria_and_activo(): void
    {
        $catA = Categoria::create(['nombre' => 'Cat A', 'slug' => 'cat-a', 'descripcion' => 'A']);
        $catB = Categoria::create(['nombre' => 'Cat B', 'slug' => 'cat-b', 'descripcion' => 'B']);

        $this->makeTour(['categoria' => $catA, 'titulo' => 'Tour Activo A', 'activo' => true]);
        $this->makeTour(['categoria' => $catB, 'titulo' => 'Tour Inactivo B', 'activo' => false]);

        $this->getJson("/api/v1/tours?categoria_id={$catA->id}&activo=true")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titulo', 'Tour Activo A');
    }
}
