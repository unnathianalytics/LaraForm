@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="text">
    @include('laraform::fields.partials.label')
    <input
        type="{{ $field->getType() }}"
        id="{{ $id }}"
        name="{{ $field->name }}"
        value="{{ $field->displayValue() }}"
        class="lf-control {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
        autocomplete="off"
        data-lf="text"
        @if ($field->getTransform()) data-lf-transform="{{ $field->getTransform() }}" @endif
        @if ($field->getMaxlength() !== null) maxlength="{{ $field->getMaxlength() }}" @endif
        @if ($field->getMinlength() !== null) minlength="{{ $field->getMinlength() }}" @endif
        @if ($field->getPlaceholder() !== null) placeholder="{{ $field->getPlaceholder() }}" @endif
        @if ($field->isRequired()) required @endif
        @if ($field->isDisabled()) disabled @endif
        @if ($field->isReadonly()) readonly @endif
        @if ($field->hasAutofocus()) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {!! $field->extraAttributes() !!}
    >
    @include('laraform::fields.partials.meta')
</div>
