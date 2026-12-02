<?php

namespace Angga\QueueMonitor\Http\Controllers;

use Angga\QueueMonitor\Data\QueueSnapshot;
use Angga\QueueMonitor\Repositories\FailedJobRepository;
use Angga\QueueMonitor\Repositories\MetricsRepository;
use Angga\QueueMonitor\Repositories\WorkerRepository;
use Angga\QueueMonitor\Services\QueueRegistry;
use Illuminate\Contracts\View\View;
use Throwable;

class DashboardController extends Controller
{
    public function __invoke(QueueRegistry $registry, MetricsRepository $metrics, WorkerRepository $workers, FailedJobRepository $failedJobs): View
    {
        return $this->page('dashboard', 'Dashboard', self::overview($registry, $metrics, $workers, $failedJobs));
    }

    /**
     * Shared by the dashboard view and the JSON stats endpoint.
     *
     * @return array<string, mixed>
     */
    public static function overview(QueueRegistry $registry, MetricsRepository $metrics, WorkerRepository $workers, FailedJobRepository $failedJobs): array
    {
        $snapshots = collect($registry->snapshots());
        $onlineWorkers = $workers->online();

        try {
            $failedTotal = $failedJobs->count();
            $failedLastHour = $failedJobs->count(now()->subHour());
        } catch (Throwable) {
            $failedTotal = $failedLastHour = 0;
        }

        return [
            'snapshots' => $snapshots,
            'totals' => [
                'pending' => $snapshots->sum('pending'),
                'delayed' => $snapshots->sum('delayed'),
                'reserved' => $snapshots->sum('reserved'),
                'failed' => $failedTotal,
                'failed_last_hour' => $failedLastHour,
                'workers' => $onlineWorkers->count(),
                'busy_workers' => $onlineWorkers->where('status', 'busy')->count(),
                'max_wait_seconds' => $snapshots->map(fn (QueueSnapshot $snapshot) => $snapshot->waitSeconds())->filter()->max(),
            ],
            'metrics' => $metrics->totals(60),
            'series' => $metrics->series(60),
            'allPaused' => $registry->allPaused(),
        ];
    }
}
