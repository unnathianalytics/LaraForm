{{-- The package-rendered panel host: a <dialog> the JS driver opens on lf:panel /
     lgrid:panel and closes on Done/×/Esc — closing resumes the deferred advance.
     Form renders it INSIDE the <form>, so slot fields post with the request. --}}
<dialog
    class="lf-panel {{ $panel->getClass() }} {{ config('laraform.classes.panel') }}"
    data-lf="panel"
    data-lf-panel-host="{{ $panel->name }}"
    @if ($panel->getWidth() !== null) style="--lf-panel-width: {{ $panel->getWidth() }}" @endif
    @if ($panel->getTitle() !== null) aria-labelledby="lf-panel-{{ $panel->name }}-title" @endif
    {!! $panel->extraAttributes() !!}
>
    <div class="lf-panel-head">
        @if ($panel->getTitle() !== null)
            <h2 class="lf-panel-title" id="lf-panel-{{ $panel->name }}-title">{{ $panel->getTitle() }}</h2>
        @endif
        <button type="button" class="lf-panel-x" data-lf-panel-close aria-label="Close">&times;</button>
    </div>
    <div class="lf-panel-body">
        @foreach ($panel->renderedSlots() as $slot)
            {!! $slot !!}
        @endforeach
    </div>
    <div class="lf-panel-foot">
        @if ($panel->getHint() !== '')
            <span class="lf-panel-hint">{{ $panel->getHint() }}</span>
        @endif
        <button type="button" class="lf-submit" data-lf-panel-done>{{ $panel->getDoneLabel() }}</button>
    </div>
</dialog>
