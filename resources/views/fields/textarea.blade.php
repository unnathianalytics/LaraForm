<div class="lf-field {{ $field->getWrapperClass() }} {{ $classes['field'] ?? '' }}{{ $error ? ' lf-field--invalid' : '' }}" data-lf-field="textarea">
    @include('laraform::fields.partials.label')
    <textarea
        id="{{ $id }}"
        name="{{ $field->name }}"
        rows="{{ $field->getRows() }}"
        class="lf-control lf-textarea {{ $field->getControlClass() }} {{ $classes['control'] ?? '' }}"
        data-lf="textarea"
        {!! $field->controlAttributes([], $error, $describedBy) !!}
    >{{ $field->displayValue() }}</textarea>
    @include('laraform::fields.partials.meta')
</div>
