# TuriPotosí — API REST (INF560 Trabajo Final)

API REST construida con **Laravel 13**, **PHP 8.3**, **PostgreSQL 18**, **Laravel Sanctum** y **Spatie Laravel Permission** para la agencia de turismo **TuriPotosí** en Potosí, Bolivia[cite: 1, 20].

## Integrante
- **Jorge Luis Quispe Garnica** — Ingeniería Informática (UATF)[cite: 21]

## Diagrama Entidad-Relación (ER)
- `users` (1) ────< `reservas` >──── (1) `tours`
- `users` (1) ────< `resenas` >──── (1) `tours`
- `users` (1) ────< `tours` (`guia_id`)
- `categorias` (1) ────< `tours` (`categoria_id`)
- `tours` (N) >────< (N) `servicios` mediante tabla pivote `servicio_tour` (`precio_adicional`, `obligatorio`)[cite: 1, 11, 20]

## Instalación y ejecución

### Con Docker Compose (PostgreSQL 18)
```bash
docker compose up -d
docker compose exec app php artisan migrate --seed
```[cite: 21, 22]

### Local / GitHub Codespaces
```bash
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan test
```[cite: 19, 20, 21]

## Usuarios de prueba por rol
| Rol | Correo | Contraseña |
| :--- | :--- | :--- |
| **Admin** | `admin@turipotosi.bo` | `Password123!` |
| **Guía** | `guia@turipotosi.bo` | `Password123!` |
| **Turista** | `turista@turipotosi.bo` | `Password123!` |

## Principales endpoints (`/api/v1`)
- `POST /api/v1/auth/register`, `POST /api/v1/auth/login` (límite 5 req/min), `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`[cite: 1, 20]
- `GET|POST /api/v1/tours`, `GET|PUT|PATCH|DELETE /api/v1/tours/{tour}`, `POST /api/v1/tours/{id}/restore`, `POST /api/v1/tours/{tour}/imagen`[cite: 10, 20]
- `GET|POST /api/v1/tours/{tour}/reservas`, `GET|POST|PUT|PATCH|DELETE /api/v1/reservas`, `POST /api/v1/reservas/{reserva}/confirmar`[cite: 10, 20]
- `GET|POST|PUT|PATCH|DELETE /api/v1/resenas`, `GET|POST|PUT|PATCH|DELETE /api/v1/categorias`, `GET|POST|PUT|PATCH|DELETE /api/v1/servicios`[cite: 10, 20]
- `GET /api/v1/admin/stats` (solo rol `Admin`)[cite: 20]

## Declaración de uso de IA
Se utilizó asistencia de IA generativa como apoyo para estructurar controladores, servicios, políticas, pruebas automatizadas, documentación y archivos de configuración, revisando y verificando cada componente en el entorno del proyecto[cite: 21].
