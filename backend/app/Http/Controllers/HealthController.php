<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => 'ok',
            'cache' => 'ok',
        ];

        $failedComponents = [];

        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $checks['database'] = 'error';
            $failedComponents[] = 'database';

            // Bersihkan koneksi PDO yang terputus agar reconnect bersih saat DB menyala kembali
            try {
                DB::purge();
            } catch (Throwable) {
                // Abaikan error saat purge koneksi
            }
        }

        try {
            $cacheKey = 'health_check';
            Cache::put($cacheKey, 'ok', 10);

            if (Cache::get($cacheKey) !== 'ok') {
                throw new RuntimeException('Cache verification failed');
            }
        } catch (Throwable) {
            $checks['cache'] = 'error';
            $failedComponents[] = 'cache';
        }

        if ($failedComponents !== []) {
            Log::error('Health check failed', [
                'actor' => 'system',
                'action' => 'health.check',
                'reason' => 'Komponen tidak sehat: '.implode(', ', $failedComponents),
                'failed_components' => $failedComponents,
            ]);

            return response()->json([
                'status' => 'unhealthy',
                'checks' => $checks,
                'failed_components' => $failedComponents,
            ], 503);
        }

        return response()->json([
            'status' => 'healthy',
            'checks' => $checks,
        ], 200);
    }
}
