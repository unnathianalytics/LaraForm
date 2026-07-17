<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: The switch-styled boolean — semantically a native checkbox (same '1'/'0' always-posted
 *       contract as CheckboxField) painted as a sliding toggle with role="switch" for
 *       assistive tech. Space toggles, Enter advances.
 *
 * Why:  A toggle communicates "takes effect immediately / a setting" where a checkbox reads
 *       as "part of the form"; shipping both costs one view + CSS because the semantics and
 *       posting contract are identical.
 *
 * When: Settings-style booleans ("Enabled", "Dark mode").
 */
final class ToggleField extends Field
{
    /** Whether the switch is on: old() round-trip or the default, cast through the truthy set. */
    public function isChecked(): bool
    {
        $value = $this->resolveValue();

        if ($value === true) {
            return true;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes', 'y'], true);
    }

    /** Always posted ('1'/'0'); ->required() means "must be on" — Laravel's accepted. */
    public function getRules(): array
    {
        return [...($this->required ? ['accepted'] : ['in:0,1']), ...$this->rules];
    }

    public function viewName(): string
    {
        return 'toggle';
    }
}
