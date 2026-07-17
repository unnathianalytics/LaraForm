<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\HasOptions;

/**
 * What: The fixed-options picker. Renders a REAL native <select> that the JS enhances into a
 *       keyboard-first listbox (typeahead, Home/End, arrows) while the native element stays
 *       the posted control — progressive enhancement, not replacement.
 *
 * Why:  Embedded options ship in the page, so this field is for SMALL, NON-SENSITIVE,
 *       tenant-invariant sets (UoM, status, voucher type) — the same client/server rule
 *       laragrid's SelectColumn established. Anything queried or large belongs on
 *       SearchSelectField.
 *
 * When: Enumerations the operator picks without searching.
 */
final class SelectField extends Field
{
    use HasOptions;

    protected function implicitRules(): array
    {
        return $this->options === [] ? [] : [\Illuminate\Validation\Rule::in($this->optionValues())];
    }

    public function viewName(): string
    {
        return 'select';
    }
}
