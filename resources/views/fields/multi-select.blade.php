{{-- A REAL native <select multiple> (name[]) the JS enhances into chips + filterable
     listbox; the native element stays the posted control. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
    $selected = $field->selectedValues();
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="multi-select">
    @include('laraform::fields.partials.label')
    <div
        class="lf-multi"
        data-lf="multi-select"
        @if ($field->getMax() !== null) data-lf-max="{{ $field->getMax() }}" @endif
        data-lf-no-results="{{ config('laraform.search_select.no_results', 'No results found') }}"
    >
        <select
            id="{{ $id }}"
            name="{{ $field->name }}[]"
            multiple
            class="lf-control lf-select {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
            data-lf-ref="select"
            @if ($field->isRequired()) required @endif
            @if ($field->isDisabled()) disabled @endif
            @if ($field->hasAutofocus()) autofocus @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {!! $field->extraAttributes() !!}
        >
            @foreach ($field->getOptions() as $option)
                <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $selected, true))>{{ $option['label'] }}</option>
            @endforeach
        </select>
    </div>
    @include('laraform::fields.partials.meta')
</div>
