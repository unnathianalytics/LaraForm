{{-- The combobox: visible search box (no name) + hidden canonical value input (the name).
     Embedded options ride a JSON script child (the laragrid config model); remote mode
     reads data-lf-url. --}}
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="search-select">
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
            class="lf-control lf-combo-input {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            role="combobox"
            aria-expanded="false"
            aria-autocomplete="list"
            aria-controls="{{ $id }}-listbox"
            autocomplete="off"
            data-lf-ref="input"
            {!! $field->controlAttributes([], $error, $describedBy) !!}
        >
        <ul class="lf-popup {{ $classes['popup'] ?? '' }}" id="{{ $id }}-listbox" role="listbox" hidden data-lf-ref="listbox"></ul>
        @if ($field->getOptions() !== [])
            <script type="application/json" data-lf-options>@json($field->getOptions())</script>
        @endif
    </div>
    @include('laraform::fields.partials.meta')
</div>
