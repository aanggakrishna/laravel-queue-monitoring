{{-- Expects $snapshot (QueueSnapshot). Optional $withDuration (bool) and $compact (bool). --}}
@php
    $routeParams = ['connection' => $snapshot->connection, 'queue' => $snapshot->queue];
    $size = ($compact ?? false) ? 'btn-sm' : '';
@endphp
@can('manageQueueMonitor')
    @if($snapshot->paused)
        <form method="post" action="{{ route('queue-monitor.queues.resume', $routeParams) }}" class="qm-inline-form">
            @csrf
            <button type="submit" class="{{ $ui('btn btn-success '.$size) }}">Resume</button>
        </form>
    @else
        <form method="post" action="{{ route('queue-monitor.queues.pause', $routeParams) }}" class="qm-inline-form {{ $ui('toolbar') }}"
              data-qm-confirm="Workers stop taking new jobs from {{ $snapshot->key() }}. Jobs that are already running finish normally."
              data-qm-confirm-title="Pause queue" data-qm-confirm-button="Pause queue">
            @csrf
            @if($withDuration ?? false)
                <select name="minutes" class="{{ $ui('select') }}" style="width:auto" aria-label="Pause duration">
                    <option value="">Until resumed</option>
                    <option value="5">5 minutes</option>
                    <option value="15">15 minutes</option>
                    <option value="60">1 hour</option>
                    <option value="240">4 hours</option>
                    <option value="1440">24 hours</option>
                </select>
            @endif
            <button type="submit" class="{{ $ui('btn btn-warning '.$size) }}">Pause</button>
        </form>
    @endif
    @if($snapshot->clearable)
        <form method="post" action="{{ route('queue-monitor.queues.clear', $routeParams) }}" class="qm-inline-form"
              data-qm-confirm="This permanently deletes every pending, delayed and reserved job on {{ $snapshot->key() }} ({{ $fmt->number($snapshot->total()) }} job(s)). Failed jobs are not affected. This cannot be undone."
              data-qm-confirm-title="Clear queue" data-qm-confirm-input="{{ $snapshot->queue }}" data-qm-confirm-button="Clear queue">
            @csrf
            <button type="submit" class="{{ $ui('btn btn-danger '.$size) }}">Clear</button>
        </form>
    @endif
@endcan
