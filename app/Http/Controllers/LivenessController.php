<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class LivenessController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'alive',
            'timestamp' => Carbon::now()->toIso8601String(),
        ]);
    }
}
