<?php

declare(strict_types=1);

namespace LaraForm\Fields\Concerns;

/**
 * What: The embedded-options fluent surface shared by the picker fields — ->options() accepting
 *       an assoc map (value => label), a list of {value, label} arrays, or a list of scalars
 *       (value === label), normalised once to a canonical list<{value, label}>.
 *
 * Why:  Options crossing to the client must have ONE shape whatever the author passed, so the
 *       select/search-select/multi-select views and JS read the same canonical list. The exact
 *       normalisation laragrid's Columns\Concerns\HasOptions established — the two packages
 *       must accept identical author shapes.
 *
 * When: Mixed into SelectField, SearchSelectField, MultiSelectField, CheckboxGroupField and
 *       RadioField.
 */
trait HasOptions
{
    /**
     * Canonical embedded options.
     *
     * @var list<array{value: string, label: string}>
     */
    protected array $options = [];

    /**
     * Declare the embedded options.
     *
     * @param  array<int|string, mixed>  $options  value => label map (string OR integer
     *                                             keys — ->pluck('name', 'id') works), list
     *                                             of {value, label} arrays, or list of
     *                                             scalar values (value === label).
     */
    public function options(array $options): static
    {
        $this->options = $this->normalizeOptions($options);

        return $this;
    }

    /**
     * The canonical embedded options.
     *
     * @return list<array{value: string, label: string}>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * The embedded option VALUES — what an in: validation rule should whitelist.
     *
     * @return list<string>
     */
    public function optionValues(): array
    {
        return array_column($this->options, 'value');
    }

    /**
     * Normalise any accepted author shape to the canonical list.
     *
     * @param  array<int|string, mixed>  $options
     * @return list<array{value: string, label: string}>
     */
    protected function normalizeOptions(array $options): array
    {
        $normalized = [];

        // A LIST (sequential keys from 0) is a bag of scalars where value === label.
        // Anything else is a value => label map — including an INTEGER-keyed one, which is
        // what ->pluck('name', 'id') hands back, so those keys must survive as the values.
        $isMap = ! array_is_list($options);

        foreach ($options as $key => $option) {
            if (is_array($option)) {
                // {value, label} entry (label falls back to the value).
                $value = (string) ($option['value'] ?? '');
                $label = (string) ($option['label'] ?? $value);
            } elseif ($isMap) {
                // Assoc map: value => label.
                $value = (string) $key;
                $label = (string) $option;
            } else {
                // Scalar list: value === label.
                $value = (string) $option;
                $label = (string) $option;
            }

            $normalized[] = ['value' => $value, 'label' => $label];
        }

        return $normalized;
    }
}
