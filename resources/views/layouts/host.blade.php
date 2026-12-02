@extends(config('queue-monitor.layout.view'))

@section(config('queue-monitor.layout.section', 'content'))
    @include('queue-monitor::partials.assets')
    <div class="qm-root qm-embedded qm-theme-{{ $ui->name() }} {{ $ui('shell') }}" data-qm-poll="{{ (int) config('queue-monitor.polling', 5) }}">
        @include('queue-monitor::partials.frame')
    </div>
@endsection
