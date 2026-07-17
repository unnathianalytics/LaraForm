@if ($field->getLabel() !== null)
    <label for="{{ $field->htmlId() }}" class="lf-label {{ config('laraform.classes.label') }}">
        {{ $field->getLabel() }}@if ($field->isRequired())<span class="lf-required" aria-hidden="true">*</span>@endif
    </label>
@endif
