<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\HasOptions;

/**
 * What: A checkbox group — native checkboxes in a fieldset/legend wrapper posting name[]
 *       (a plain array server-side). ->inline() lays the options in a row.
 *
 * Why:  Native checkboxes are the accessible any-of control; the package adds the fieldset
 *       semantics, canonical options, error/help wiring, and Enter-advance treating the
 *       group as one field (Space toggles, Enter moves on).
 *
 * When: Any-of-few choices (features, days of week, applicable taxes).
 */
final class CheckboxGroupField extends Field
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

    /**
     * The checked values as a list of strings (old() array or declared default).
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
        return ['array'];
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
        return 'checkbox-group';
    }
}
