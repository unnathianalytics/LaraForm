{{-- Radio group: fieldset/legend semantics; the browser provides the roving arrow-key
     model. Enter-advance treats the whole group as ONE field. --}}
@php
    $bag = $errors ?? new \Illuminate\Support\ViewErrorBag;
    $error = $bag->first($field->stateKey());
    $id = $field->htmlId();
    $describedBy = trim(($field->getHelp() !== null ? $id.'-help ' : '').($error ? $id.'-error' : ''));
    $selected = (string) $field->displayValue();
@endphp
<fieldset
    class="lf-field lf-fieldset {{ $field->getWrapperClass() }} {{ config('laraform.classes.field') }}{{ $error ? ' lf-field--invalid' : '' }}"
    data-lf-field="radio"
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
                    type="radio"
                    id="{{ $id }}-{{ $index }}"
                    name="{{ $field->name }}"
                    value="{{ $option['value'] }}"
                    class="lf-radio {{ $field->getControlClass() }} {{ config('laraform.classes.control') }}"
                    @checked($selected !== '' && $selected === $option['value'])
                    @if ($field->isRequired()) required @endif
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
