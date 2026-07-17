{{-- The combobox: visible search box (no name) + hidden canonical value input (the name).
     Embedded options ride a JSON script child (the laragrid config model); remote mode
     reads data-lf-url. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="search-select">
    @include('laraform::fields.partials.label')
    <div
        class="lf-combo"
        data-lf="search-select"
        @if ($field->getOptionsUrl() !== null) data-lf-url="{{ $field->getOptionsUrl() }}" @endif
        @if ($field->getSearchVia() !== null) data-lf-search="{{ $field->getSearchVia() }}" @endif
        data-lf-debounce="{{ $field->getDebounce() }}"
        data-lf-min-chars="{{ $field->getMinChars() }}"
        data-lf-no-results="{{ $field->getNoResultsText() }}"
    >
        <input type="hidden" name="{{ $field->name }}" value="{{ $field->displayValue() }}" data-lf-ref="value">
        <input
            type="text"
            id="{{ $id }}"
            value="{{ $field->displayLabel() }}"
            class="lf-control lf-combo-input {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
            role="combobox"
            aria-expanded="false"
            aria-autocomplete="list"
            aria-controls="{{ $id }}-listbox"
            autocomplete="off"
            data-lf-ref="input"
            @if ($field->getPlaceholder() !== null) placeholder="{{ $field->getPlaceholder() }}" @endif
            @if ($field->isRequired()) required @endif
            @if ($field->isDisabled()) disabled @endif
            @if ($field->isReadonly()) readonly @endif
            @if ($field->hasAutofocus()) autofocus @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {!! $field->extraAttributes() !!}
        >
        <ul class="lf-popup {{ config('laraform.classes.popup') }}" id="{{ $id }}-listbox" role="listbox" hidden data-lf-ref="listbox"></ul>
        @if ($field->getOptions() !== [])
            <script type="application/json" data-lf-options>@json($field->getOptions())</script>
        @endif
    </div>
    @include('laraform::fields.partials.meta')
</div>
