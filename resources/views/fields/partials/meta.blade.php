{{-- Help text + validation error — ids match the control's aria-describedby wiring. --}}
@if ($field->getHelp() !== null)
    <p class="lf-help {{ config('laraform.classes.help') }}" id="{{ $field->htmlId() }}-help">{{ $field->getHelp() }}</p>
@endif
@if (! empty($error))
    <p class="lf-error {{ config('laraform.classes.error') }}" id="{{ $field->htmlId() }}-error" role="alert">{{ $error }}</p>
@endif
