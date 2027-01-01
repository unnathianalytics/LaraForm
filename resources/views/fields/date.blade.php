{{-- The Busy-style date field: visible freeform box (no name) + hidden canonical input
     (the name). The JS resolves typed text on Enter/blur, snaps the display, fills the
     hidden value — unparseable text refuses the advance. --}}
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="date">
    @include('laraform::fields.partials.label')
    <div
        class="lf-date"
        data-lf="date"
        data-lf-display="{{ $field->getDisplayFormat() }}"
        data-lf-value-format="{{ $field->getValueFormat() }}"
        @if ($field->getFyStartMonth() !== null) data-lf-fy-month="{{ $field->getFyStartMonth() }}" data-lf-fy-year="{{ $field->resolvedFyStartYear() }}" @endif
    >
        <input type="hidden" name="{{ $field->name }}" value="{{ $field->canonicalValue() }}" data-lf-ref="value">
        <input
            type="text"
            id="{{ $id }}"
            value="{{ $field->displayValue() }}"
            class="lf-control lf-date-input {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            inputmode="numeric"
            autocomplete="off"
            placeholder="{{ $field->getPlaceholder() ?? strtr($field->getDisplayFormat(), ['d' => 'dd', 'm' => 'mm', 'Y' => 'yyyy', 'M' => 'mmm']) }}"
            data-lf-ref="input"
            {{-- the placeholder above already carries the format hint fallback --}}
            {!! $field->controlAttributes(['placeholder' => false], $error, $describedBy) !!}
        >
    </div>
    @include('laraform::fields.partials.meta')
</div>
