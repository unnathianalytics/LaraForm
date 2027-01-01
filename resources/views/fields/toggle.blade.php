{{-- Switch-styled checkbox: same '1'/'0' always-posted contract, role="switch" for AT. --}}
<div class="lf-field lf-field--check {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="toggle">
    <input type="hidden" name="{{ $field->name }}" value="0">
    <label class="lf-check-row" for="{{ $id }}">
        <input
            type="checkbox"
            id="{{ $id }}"
            name="{{ $field->name }}"
            value="1"
            class="lf-toggle {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
            role="switch"
            data-lf="toggle"
            @checked($field->isChecked())
            {{-- placeholder/readonly are meaningless on a switch — suppressed. --}}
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
