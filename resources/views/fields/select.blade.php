{{-- A REAL native select the JS enhances (typeahead popup listbox) — it stays the posted
     control, so no-JS submission and server handling are untouched. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
    $selected = (string) $field->displayValue();
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="select">
    @include('laraform::fields.partials.label')
    <select
        id="{{ $id }}"
        name="{{ $field->name }}"
        class="lf-control lf-select {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
        data-lf="select"
        @if ($field->isRequired()) required @endif
        @if ($field->isDisabled()) disabled @endif
        @if ($field->hasAutofocus()) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {!! $field->extraAttributes() !!}
    >
        @if ($field->getPlaceholder() !== null)
            <option value="">{{ $field->getPlaceholder() }}</option>
        @endif
        @foreach ($field->getOptions() as $option)
            <option value="{{ $option['value'] }}" @selected($selected !== '' && $selected === $option['value'])>{{ $option['label'] }}</option>
        @endforeach
    </select>
    @include('laraform::fields.partials.meta')
</div>
