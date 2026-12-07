<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\TourApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function __construct(private readonly TourApiService $tourService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()?->hasRole('Admin')) {
            abort(403, 'Solo el rol Admin puede acceder a las estadísticas.');
        }

        return response()->json([
            'data' => $this->tourService->stats(),
        ], 200);
    }
}
