# angga/queue-monitor

Horizon-style queue dashboard for Laravel 13. Works with the **redis** and **database** drivers (full support) and shows counters for other drivers (SQS, Beanstalkd).

## Features

- Dashboard: pending, delayed, running and failed counts per connection/queue, oldest wait time, throughput chart, online workers. Refreshes automatically.
- Queue detail: browse pending, delayed and running jobs, view a job's payload, delete a single job.
- Pause / resume a queue (indefinitely or for a set time), pause / resume all queues, clear a queue (you must type the queue name), restart all workers, stop a single worker.
- Failed jobs: search, filter, details (exception, stack trace, decoded job data), retry one / selected / all (optionally onto another queue), delete, flush, CSV export.
- Recent jobs (history), per-queue and per-job metrics, job batches (progress, retry failed, cancel, delete), audit log of every action.
- Alerts (mail and Slack-compatible webhook) for queue size, wait time, failure spikes and queues without workers.
- Themes: `bootstrap`, `tailwind`, `custom`. Renders standalone or inside your own layout. Dark mode.
- JSON endpoint: `GET /queue-monitor/api/stats`.

## Installation

From a Git repository (after publishing the package):

```bash
composer config repositories.queue-monitor vcs https://github.com/<you>/queue-monitor
composer require angga/queue-monitor
```

Or from a local folder:

```json
"repositories": [{ "type": "path", "url": "packages/angga/queue-monitor", "options": { "symlink": true } }]
```

```bash
composer require angga/queue-monitor:@dev
php artisan migrate
php artisan vendor:publish --tag=queue-monitor-config   # optional
php artisan queue:restart                               # workers must reload to start recording
```

The scheduler runs `queue-monitor:prune` hourly, and `queue-monitor:check` every minute when alerts are enabled. Make sure `schedule:run` runs on your server.

## Authorization

The dashboard needs the `viewQueueMonitor` gate, and every action that changes state needs `manageQueueMonitor`. By default both allow access only in the `local` environment. Define them in your `AppServiceProvider`:

```php
Gate::define('viewQueueMonitor', fn (User $user) => $user->is_admin);
Gate::define('manageQueueMonitor', fn (User $user) => $user->is_admin);
```

Add `auth` to `queue-monitor.middleware` if the gates require a logged-in user.

## Configuration highlights (`config/queue-monitor.php`)

| Key | Purpose |
|---|---|
| `connections` | `['redis' => '*', 'database' => ['default', 'emails']]`. `*` discovers queue names. Empty = default connection. |
| `theme` | `bootstrap`, `tailwind` or `custom` (env `QUEUE_MONITOR_THEME`). |
| `layout.view` / `layout.section` | Render inside a host layout, e.g. `layouts.app` / `content`. `null` = standalone page. |
| `classes.<theme>` | Override the CSS classes of any element, e.g. `['custom' => ['btn-primary' => 'my-btn']]`. |
| `assets` | CDN URLs for Bootstrap / Tailwind, extra stylesheets. Set to `null` if your layout already loads them. |
| `record.*` | Turn history, metrics or worker tracking off. |
| `mask_keys` | Key fragments whose values are hidden in payloads and exports. |
| `alerts.*` | Thresholds, mail recipients, webhook URL, cooldown. |
| `retention.*` | Hours kept by `queue-monitor:prune`. |

The `custom` theme reads common design tokens (`--bg-primary`, `--text-default`, `--border-default`, ...), so inside a host design system it adopts the host colours. Override any `--qm-*` CSS variable to restyle it.

The `tailwind` theme uses the Tailwind browser build from a CDN by default. For production, add the package views to your Tailwind sources (`@source "../../vendor/angga/queue-monitor/resources/views";`) and set `assets.tailwind` to `null`.

## Notes and limits

- **Pause** requires workers and the web app to share the same cache store; the worker finishes its current job first.
- **Restart workers** uses `queue:restart`: each worker exits after its current job. It only comes back if a process manager (Supervisor, systemd, Docker) restarts it.
- **Stop worker** stops one worker between jobs (uses SIGTERM when `ext-posix` is available).
- Payloads are never unserialized for display. Retrying uses the same restore logic as `php artisan queue:retry`.
- Recording costs about three small writes per processed job. Disable `record.history` on very high-throughput queues if needed.

## Commands

```bash
php artisan queue-monitor:prune [--history=72] [--metrics=168] [--audits=2160]
php artisan queue-monitor:check [--dry-run]
```
