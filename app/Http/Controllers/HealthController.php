<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $checks = [
            'database' => false,
            'cache' => false,
            'storage' => false,
        ];

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (\Throwable $e) {
            $checks['database'] = false;
        }

        try {
            $probeKey = 'health_probe:' . uniqid('', true);
            Cache::put($probeKey, 'ok', 10);
            $checks['cache'] = Cache::get($probeKey) === 'ok';
            Cache::forget($probeKey);
        } catch (\Throwable $e) {
            $checks['cache'] = false;
        }

        $checks['storage'] = is_writable(storage_path('logs'));

        $healthy = $checks['database'] && $checks['cache'] && $checks['storage'];

        return response()->json([
            'status' => $healthy ? 'healthy' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
