<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\HasOptions;

/**
 * What: A radio group — native radios in a fieldset/legend wrapper, one per option.
 *       ->inline() lays the options in a row instead of a column.
 *
 * Why:  Native radio groups already carry the roving-focus arrow-key model (the browser
 *       implements the ARIA pattern); the package adds only the fieldset semantics, the
 *       error/help wiring, and Enter-advance treating the GROUP as one field.
 *
 * When: One-of-few choices the operator should see all of (payment mode, gender, type).
 */
final class RadioField extends Field
{
    use HasOptions;

    protected bool $inline = false;

    /** Lay the options in a row instead of a column. */
    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    public function isInline(): bool
    {
        return $this->inline;
    }

    protected function implicitRules(): array
    {
        return $this->options === [] ? [] : [\Illuminate\Validation\Rule::in($this->optionValues())];
    }

    public function viewName(): string
    {
        return 'radio';
    }
}
