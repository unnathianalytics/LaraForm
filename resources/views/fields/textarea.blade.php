@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
@endphp
<div class="lf-field {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="textarea">
    @include('laraform::fields.partials.label')
    <textarea
        id="{{ $id }}"
        name="{{ $field->name }}"
        rows="{{ $field->getRows() }}"
        class="lf-control lf-textarea {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
        data-lf="textarea"
        @if ($field->getPlaceholder() !== null) placeholder="{{ $field->getPlaceholder() }}" @endif
        @if ($field->isRequired()) required @endif
        @if ($field->isDisabled()) disabled @endif
        @if ($field->isReadonly()) readonly @endif
        @if ($field->hasAutofocus()) autofocus @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {!! $field->extraAttributes() !!}
    >{{ $field->displayValue() }}</textarea>
    @include('laraform::fields.partials.meta')
</div>
