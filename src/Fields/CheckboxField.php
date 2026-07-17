<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: A single native checkbox posting '1' checked / '0' unchecked (a paired hidden input
 *       makes the unchecked state post too, so the server always receives the key). The label
 *       renders BESIDE the box (checkbox convention), Space toggles, Enter advances.
 *
 * Why:  Native checkboxes are already the accessible, keyboard-correct control — no
 *       enhancement needed beyond styling and the always-posted contract (an absent key is
 *       the classic unchecked-checkbox bug in update forms).
 *
 * When: Booleans presented as opt-ins ("Is active", "Send email").
 */
final class CheckboxField extends Field
{
    /** Whether the box is checked: old() round-trip or the default, cast through the truthy set. */
    public function isChecked(): bool
    {
        $value = $this->resolveValue();

        if ($value === true) {
            return true;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'on', 'yes', 'y'], true);
    }

    /** Always posted ('1'/'0'); ->required() means "must be ticked" — Laravel's accepted. */
    public function getRules(): array
    {
        return [...($this->required ? ['accepted'] : ['in:0,1']), ...$this->rules];
    }

    public function viewName(): string
    {
        return 'checkbox';
    }
}
