<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class StatusController extends Controller
{
    public function __invoke(): Response
    {
        $components = [
            $this->checkApplication(),
            $this->checkDatabase(),
            $this->checkCache(),
        ];

        $allOperational = collect($components)->every(
            fn (array $component): bool => $component['status'] === 'operational',
        );

        return Inertia::render('marketing/Status', [
            'overallStatus' => $allOperational ? 'operational' : 'degraded',
            'checkedAt' => now()->toIso8601String(),
            'components' => $components,
        ]);
    }

    /**
     * @return array{key: string, status: string, latencyMs: int}
     */
    private function checkApplication(): array
    {
        return [
            'key' => 'application',
            'status' => 'operational',
            'latencyMs' => 1,
        ];
    }

    /**
     * @return array{key: string, status: string, latencyMs: int}
     */
    private function checkDatabase(): array
    {
        $startedAt = hrtime(true);

        try {
            DB::select('select 1');
            $status = 'operational';
        } catch (Throwable) {
            $status = 'degraded';
        }

        return [
            'key' => 'database',
            'status' => $status,
            'latencyMs' => $this->elapsedMilliseconds($startedAt),
        ];
    }

    /**
     * @return array{key: string, status: string, latencyMs: int}
     */
    private function checkCache(): array
    {
        $startedAt = hrtime(true);

        try {
            $probeKey = 'health:status:probe';
            Cache::put($probeKey, 'ok', 10);
            $status = Cache::get($probeKey) === 'ok' ? 'operational' : 'degraded';
        } catch (Throwable) {
            $status = 'degraded';
        }

        return [
            'key' => 'cache',
            'status' => $status,
            'latencyMs' => $this->elapsedMilliseconds($startedAt),
        ];
    }

    private function elapsedMilliseconds(int $startedAt): int
    {
        return max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000));
    }
}
