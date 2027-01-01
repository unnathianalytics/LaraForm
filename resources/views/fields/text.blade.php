<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="text">
    @include('laraform::fields.partials.label')
    <input
        type="{{ $field->getType() }}"
        id="{{ $id }}"
        name="{{ $field->name }}"
        value="{{ $field->displayValue() }}"
        class="lf-control {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
        autocomplete="off"
        data-lf="text"
        {!! $field->controlAttributes([
            'data-lf-transform' => $field->getTransform(),
            'maxlength' => $field->getMaxlength(),
            'minlength' => $field->getMinlength(),
        ], $error, $describedBy) !!}
    >
    @include('laraform::fields.partials.meta')
</div>
