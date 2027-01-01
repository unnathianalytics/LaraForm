{{-- Single checkbox: hidden '0' pairs the box so the unchecked state posts too. Label
     renders BESIDE the control (checkbox convention). --}}
<div class="lf-field lf-field--check {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="checkbox">
    <input type="hidden" name="{{ $field->name }}" value="0">
    <label class="lf-check-row" for="{{ $id }}">
        <input
            type="checkbox"
            id="{{ $id }}"
            name="{{ $field->name }}"
            value="1"
            class="lf-checkbox {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            data-lf="checkbox"
            @checked($field->isChecked())
            {{-- placeholder/readonly are meaningless on a checkbox — suppressed. --}}
            {!! $field->controlAttributes(['placeholder' => false, 'readonly' => false], $error, $describedBy) !!}
        >
        @if ($field->getLabel() !== null)
            <span class="lf-label lf-label--inline {{ $classes['label'] ?? '' }}">
                {{ $field->getLabel() }}@if ($field->isRequired())<span class="lf-required" aria-hidden="true">*</span>@endif
            </span>
        @endif
    </label>
    @include('laraform::fields.partials.meta')
</div>
