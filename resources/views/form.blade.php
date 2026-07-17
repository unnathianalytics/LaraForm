{{-- The Form wrapper: CSRF, method spoofing, the Enter-advance data contract, novalidate
     (the server is the validation authority; browser popups fight data-entry flow). --}}
<form
    action="{{ $form->getAction() }}"
    method="{{ $form->formMethod() }}"
    @if ($form->getId()) id="{{ $form->getId() }}" @endif
    class="lf-form {{ config('laraform.classes.form') }}"
    data-lf-form
    data-lf-enter="{{ $form->enterAdvanceEnabled() ? '1' : '0' }}"
    data-lf-enter-last="{{ $form->enterOnLastBehaviour() }}"
    data-lf-messages="{{ json_encode(config('laraform.messages', [])) }}"
    novalidate
    {!! $form->extraAttributes() !!}
>
    @if ($form->needsCsrf())
        @csrf
    @endif

    @if ($form->spoofedMethod())
        @method($form->spoofedMethod())
    @endif

    @foreach ($form->getFields() as $field)
        {!! $field !!}
    @endforeach

    @foreach ($form->panels() as $panel)
        {!! $panel !!}
    @endforeach

    @if ($form->getSubmitLabel() !== null)
        <div class="lf-actions">
            <button type="submit" class="lf-submit">{{ $form->getSubmitLabel() }}</button>
        </div>
    @endif
</form>
