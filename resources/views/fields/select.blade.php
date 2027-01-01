{{-- A REAL native select the JS enhances (typeahead popup listbox) — it stays the posted
     control, so no-JS submission and server handling are untouched. --}}
@php($selected = (string) $field->displayValue())
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="select">
    @include('laraform::fields.partials.label')
    <select
        id="{{ $id }}"
        name="{{ $field->name }}"
        class="lf-control lf-select {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
        data-lf="select"
        {{-- placeholder/readonly are meaningless on a <select> — suppressed. --}}
        {!! $field->controlAttributes(['placeholder' => false, 'readonly' => false], $error, $describedBy) !!}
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
