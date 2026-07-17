{{-- Checkbox group: fieldset/legend, posts name[] — a plain array server-side. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
    $selected = $field->selectedValues();
@endphp
<fieldset
    class="lf-field lf-fieldset {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}"
    data-lf-field="checkbox-group"
    data-lf="group"
    @if ($field->isRequired()) data-lf-required @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
>
    @if ($field->getLabel() !== null)
        <legend class="lf-label {{ config('laraform.classes.label') }}">
            {{ $field->getLabel() }}@if ($field->isRequired())<span class="lf-required" aria-hidden="true">*</span>@endif
        </legend>
    @endif
    <div class="lf-group{{ $field->isInline() ? ' lf-group--inline' : '' }}">
        @foreach ($field->getOptions() as $index => $option)
            <label class="lf-check-row" for="{{ $id }}-{{ $index }}">
                <input
                    type="checkbox"
                    id="{{ $id }}-{{ $index }}"
                    name="{{ $field->name }}[]"
                    value="{{ $option['value'] }}"
                    class="lf-checkbox {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
                    @checked(in_array($option['value'], $selected, true))
                    @if ($field->isDisabled()) disabled @endif
                    @if ($error) aria-invalid="true" @endif
                    {!! $field->extraAttributes() !!}
                >
                <span class="lf-label lf-label--inline">{{ $option['label'] }}</span>
            </label>
        @endforeach
    </div>
    @include('laraform::fields.partials.meta')
</fieldset>
