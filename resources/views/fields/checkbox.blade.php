{{-- Single checkbox: hidden '0' pairs the box so the unchecked state posts too. Label
     renders BESIDE the control (checkbox convention). --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="lf-field lf-field--check {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="checkbox">
    <input type="hidden" name="{{ $field->name }}" value="0">
    <label class="lf-check-row" for="{{ $id }}">
        <input
            type="checkbox"
            id="{{ $id }}"
            name="{{ $field->name }}"
            value="1"
            class="lf-checkbox {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
            data-lf="checkbox"
            @checked($field->isChecked())
            @if ($field->isRequired()) required @endif
            @if ($field->isDisabled()) disabled @endif
            @if ($field->hasAutofocus()) autofocus @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {!! $field->extraAttributes() !!}
        >
        @if ($field->getLabel() !== null)
            <span class="lf-label lf-label--inline {{ config('laraform.classes.label') }}">
                {{ $field->getLabel() }}@if ($field->isRequired())<span class="lf-required" aria-hidden="true">*</span>@endif
            </span>
        @endif
    </label>
    @include('laraform::fields.partials.meta')
</div>
