<?php

namespace Angga\QueueMonitor\Http\Controllers;

use Angga\QueueMonitor\Data\QueueSnapshot;
use Angga\QueueMonitor\QueueMonitor;
use Angga\QueueMonitor\Repositories\FailedJobRepository;
use Angga\QueueMonitor\Repositories\MetricsRepository;
use Angga\QueueMonitor\Repositories\WorkerRepository;
use Angga\QueueMonitor\Services\QueueRegistry;
use Illuminate\Http\JsonResponse;

/**
 * Machine-readable snapshot for external monitoring (same access rules as the dashboard).
 */
class ApiController extends Controller
{
    public function __invoke(QueueRegistry $registry, MetricsRepository $metrics, WorkerRepository $workers, FailedJobRepository $failedJobs): JsonResponse
    {
        $overview = DashboardController::overview($registry, $metrics, $workers, $failedJobs);

        return response()->json([
            'version' => QueueMonitor::VERSION,
            'generated_at' => now()->toIso8601String(),
            'all_paused' => $overview['allPaused'],
            'totals' => $overview['totals'],
            'last_hour' => $overview['metrics'],
            'queues' => $overview['snapshots']->map(fn (QueueSnapshot $snapshot) => $snapshot->toArray())->values(),
            'workers' => $workers->online()->map(fn (object $worker) => [
                'id' => $worker->id,
                'connection' => $worker->connection,
                'queue' => $worker->queue,
                'status' => $worker->status,
                'current_job' => $worker->current_job,
                'jobs_processed' => (int) $worker->jobs_processed,
                'memory_mb' => (int) $worker->memory_mb,
                'last_seen_at' => $worker->last_seen_at,
            ])->values(),
        ]);
    }
}
