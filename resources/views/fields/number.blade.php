{{-- The masked amount/quantity field: visible grouped box (no name) + hidden raw
     fixed-scale input (the name). Never type=number — grouping, partial input and paste
     behave predictably on masked text (the laragrid NumberEditor lesson). --}}
<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="number">
    @include('laraform::fields.partials.label')
    <div
        class="lf-number{{ $field->getPrefix() !== '' ? ' lf-number--prefixed' : '' }}"
        data-lf="number"
        data-lf-scale="{{ $field->scale() }}"
        data-lf-grouping="{{ $field->getGrouping() }}"
        data-lf-negative="{{ $field->allowsNegative() ? '1' : '0' }}"
        @if ($field->getMin() !== null) data-lf-min="{{ $field->getMin() }}" @endif
        @if ($field->getMax() !== null) data-lf-max="{{ $field->getMax() }}" @endif
    >
        <input type="hidden" name="{{ $field->name }}" value="{{ $field->rawValue() }}" data-lf-ref="value">
        @if ($field->getPrefix() !== '')
            <span class="lf-number-prefix" aria-hidden="true">{{ $field->getPrefix() }}</span>
        @endif
        <input
            type="text"
            id="{{ $id }}"
            value="{{ $field->displayValue() }}"
            class="lf-control lf-number-input {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            inputmode="decimal"
            autocomplete="off"
            data-lf-ref="input"
            {!! $field->controlAttributes([], $error, $describedBy) !!}
        >
    </div>
    @include('laraform::fields.partials.meta')
</div>
