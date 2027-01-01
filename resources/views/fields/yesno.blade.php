{{-- The Y/N field: one-character visible box (no name) + hidden '1'/'0' input (the name).
     Typing y/n fills it, Space and Up/Down toggle — the laragrid YesNoColumn model. --}}
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="yesno">
    @include('laraform::fields.partials.label')
    <div class="lf-yesno" data-lf="yesno">
        <input type="hidden" name="{{ $field->name }}" value="{{ $field->postedValue() }}" data-lf-ref="value">
        <input
            type="text"
            id="{{ $id }}"
            value="{{ $field->displayValue() }}"
            class="lf-control lf-yesno-input {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            maxlength="1"
            autocomplete="off"
            placeholder="{{ $field->getPlaceholder() ?? 'Y/N' }}"
            data-lf-ref="input"
            {{-- the placeholder above already carries the Y/N fallback --}}
            {!! $field->controlAttributes(['placeholder' => false], $error, $describedBy) !!}
        >
    </div>
    @include('laraform::fields.partials.meta')
</div>
