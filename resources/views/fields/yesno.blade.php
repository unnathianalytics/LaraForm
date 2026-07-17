{{-- The Y/N field: one-character visible box (no name) + hidden '1'/'0' input (the name).
     Typing y/n fills it, Space and Up/Down toggle — the laragrid YesNoColumn model. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="yesno">
    @include('laraform::fields.partials.label')
    <div class="lf-yesno" data-lf="yesno">
        <input type="hidden" name="{{ $field->name }}" value="{{ $field->postedValue() }}" data-lf-ref="value">
        <input
            type="text"
            id="{{ $id }}"
            value="{{ $field->displayValue() }}"
            class="lf-control lf-yesno-input {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
            maxlength="1"
            autocomplete="off"
            placeholder="{{ $field->getPlaceholder() ?? 'Y/N' }}"
            data-lf-ref="input"
            @if ($field->isRequired()) required @endif
            @if ($field->isDisabled()) disabled @endif
            @if ($field->isReadonly()) readonly @endif
            @if ($field->hasAutofocus()) autofocus @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {!! $field->extraAttributes() !!}
        >
    </div>
    @include('laraform::fields.partials.meta')
</div>
