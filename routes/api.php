<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\LivenessController;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\ReadinessController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');
Route::get('/health/live', LivenessController::class)->name('health.live');
Route::get('/health/ready', ReadinessController::class)->name('health.ready');
Route::get('/metrics', MetricsController::class)->name('metrics');
