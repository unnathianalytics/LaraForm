{{-- Help text + validation error — ids match the control's aria-describedby wiring.
     $error, $id and $classes come from the field's render state (computed once). --}}
@if ($field->getHelp() !== null)
    <p class="lf-help {{ $classes['help'] ?? '' }}" id="{{ $id ?? $field->htmlId() }}-help">{{ $field->getHelp() }}</p>
@endif
@if (! empty($error))
    <p class="lf-error {{ $classes['error'] ?? '' }}" id="{{ $id ?? $field->htmlId() }}-error" role="alert">{{ $error }}</p>
@endif
