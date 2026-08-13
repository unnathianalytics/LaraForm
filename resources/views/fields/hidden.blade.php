{{-- Invisible state riding the form: no wrapper, no label, never a focus stop
     (type=hidden is excluded from the flow's selector). --}}
<input
    type="hidden"
    id="{{ $field->htmlId() }}"
    name="{{ $field->name }}"
    value="{{ $field->displayValue() }}"
    {!! $field->extraAttributes() !!}
>
