<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\HasOptions;

/**
 * What: The multiple-choice picker: a native <select multiple> the JS enhances into a chips +
 *       filterable listbox combo (Space toggles an option, Backspace in the empty search box
 *       removes the last chip). The native element stays the posted control (name[]).
 *
 * Why:  Multi-selection needs visible state (chips) AND a keyboard path that never leaves the
 *       field; enhancing the native multiple keeps no-JS submission and server-side handling
 *       (a plain array) untouched.
 *
 * When: Tags, categories, multi-assignments — small embedded sets.
 */
final class MultiSelectField extends Field
{
    use HasOptions;

    protected ?int $max = null;

    /** Cap how many options may be selected. */
    public function max(int $max): static
    {
        $this->max = max(1, $max);

        return $this;
    }

    public function getMax(): ?int
    {
        return $this->max;
    }

    /**
     * The selected values as a list of strings (old() array or declared default).
     *
     * @return list<string>
     */
    public function selectedValues(): array
    {
        $value = $this->resolveValue();

        if ($value === null || $value === '') {
            return [];
        }

        return array_map('strval', is_array($value) ? array_values($value) : [$value]);
    }

    protected function implicitRules(): array
    {
        $rules = ['array'];
        if ($this->max !== null) {
            $rules[] = 'max:'.$this->max;
        }

        return $rules;
    }

    public function ruleEntries(): array
    {
        $entries = parent::ruleEntries();
        if ($this->options !== []) {
            $entries[$this->stateKey().'.*'] = [\Illuminate\Validation\Rule::in($this->optionValues())];
        }

        return $entries;
    }

    public function viewName(): string
    {
        return 'multi-select';
    }
}
