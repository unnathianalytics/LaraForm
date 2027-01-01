{{-- A REAL native <select multiple> (name[]) the JS enhances into chips + filterable
     listbox; the native element stays the posted control. --}}
@php($selected = $field->selectedValues())
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="multi-select">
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
            class="lf-control lf-select {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            data-lf-ref="select"
            {{-- placeholder/readonly are meaningless on a <select> — suppressed. --}}
            {!! $field->controlAttributes(['placeholder' => false, 'readonly' => false], $error, $describedBy) !!}
        >
            @foreach ($field->getOptions() as $option)
                <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $selected, true))>{{ $option['label'] }}</option>
            @endforeach
        </select>
    </div>
    @include('laraform::fields.partials.meta')
</div>
