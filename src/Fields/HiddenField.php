<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: A plain `<input type="hidden">` — no wrapper, no label, no widget, never a focus
 *       stop. Posts its value with the form and round-trips old() like every other field;
 *       the laragrid HiddenColumn as a form field.
 *
 * Why:  Real forms carry invisible state — parent ids, mode flags, tokens — and it should
 *       ride the same fluent definition (and Form::rules() aggregation) as everything
 *       else instead of being hand-written into the blade. The element gets an id, so the
 *       Livewire bridge can target it (LaraForm.setValue('#lf-company-id', ...)); commits
 *       are the host's business — the package attaches no behaviour.
 *
 * When: HiddenField::make('company_id')->default($companyId), redirect targets,
 *       wizard-step markers.
 */
final class HiddenField extends Field
{
    public function viewName(): string
    {
        return 'hidden';
    }
}
