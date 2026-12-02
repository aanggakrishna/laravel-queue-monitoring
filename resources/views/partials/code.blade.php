{{-- Expects $id and $content. --}}
<div class="qm-code">
    <button type="button" class="{{ $ui('btn btn-secondary btn-sm') }}" data-qm-copy="{{ $id }}">Copy</button>
    <pre class="{{ $ui('pre') }}" id="{{ $id }}">{{ $content }}</pre>
</div>
