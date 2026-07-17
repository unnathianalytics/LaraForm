<?php

declare(strict_types=1);

namespace LaraForm\Fields\Concerns;

/**
 * What: The shared numeric surface for MoneyField/IntegerField — grouping style, negative
 *       opt-out, a display prefix, and the pure PHP formatter that mirrors the client one
 *       (fixed scale, half-up, 'plain' 1,234,567 or 'indian' 12,34,567 grouping).
 *
 * Why:  The visible box shows GROUPED text while a hidden input posts the raw fixed-scale
 *       string; server-side rendering of an initial/old value must produce exactly what the
 *       client formatter would, or the field repaints on first focus. Same anti-drift pair
 *       discipline as laragrid's formatters (PHP authoritative, JS mirrors).
 *
 * When: Mixed into MoneyField and IntegerField; the JS twin lives in laraform.js.
 */
trait FormatsNumbers
{
    /** 'plain' | 'indian' — thousands grouping style, else config laraform.number.grouping. */
    protected ?string $grouping = null;

    /** Whether negative values are accepted (the minus key is rejected when false). */
    protected bool $negative = true;

    /** Display-only prefix rendered inside the field (₹, $, %...). Never posted. */
    protected string $prefix = '';

    /** Inclusive numeric bounds — enforced client-side at Enter AND as min:/max: rules. */
    protected int|float|null $min = null;

    protected int|float|null $max = null;

    public function grouping(string $style): static
    {
        $this->grouping = $style === 'indian' ? 'indian' : 'plain';

        return $this;
    }

    /** Indian 12,34,567 grouping shorthand. */
    public function indian(): static
    {
        return $this->grouping('indian');
    }

    public function negative(bool $allowed = true): static
    {
        $this->negative = $allowed;

        return $this;
    }

    /** Display-only prefix (₹, $ ...) rendered before the input text. */
    public function prefix(string $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    /** Inclusive minimum value (client gate at Enter + a min: rule server-side). */
    public function min(int|float $min): static
    {
        $this->min = $min;

        return $this;
    }

    /** Inclusive maximum value (client gate at Enter + a max: rule server-side). */
    public function max(int|float $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function getMin(): int|float|null
    {
        return $this->min;
    }

    public function getMax(): int|float|null
    {
        return $this->max;
    }

    /** The shared numeric rule set: the base kind + declared bounds. @return list<string> */
    protected function numericRules(string $kind): array
    {
        $rules = [$kind];
        if ($this->min !== null) {
            $rules[] = 'min:'.$this->min;
        }
        if ($this->max !== null) {
            $rules[] = 'max:'.$this->max;
        }

        return $rules;
    }

    public function getGrouping(): string
    {
        return $this->grouping ?? (string) (config('laraform.number.grouping') ?? 'plain');
    }

    public function allowsNegative(): bool
    {
        return $this->negative;
    }

    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /** The raw fixed-scale string for the hidden input ('' when empty). */
    public function rawValue(): string
    {
        $value = $this->resolveValue();

        if ($value === null || $value === '') {
            return '';
        }

        $number = (float) str_replace([',', ' '], '', (string) $value);

        return number_format($number, $this->scale(), '.', '');
    }

    /** The grouped display text for the visible box. */
    public function displayValue(): string
    {
        $raw = $this->rawValue();

        return $raw === '' ? '' : $this->group($raw);
    }

    /** Group a fixed-scale plain string per the configured style. */
    protected function group(string $fixed): string
    {
        $negative = str_starts_with($fixed, '-');
        $abs = $negative ? substr($fixed, 1) : $fixed;
        [$int, $frac] = array_pad(explode('.', $abs, 2), 2, '');

        if ($this->getGrouping() === 'indian') {
            // Last 3 digits, then 2-digit groups: 1234567 → 12,34,567.
            if (strlen($int) > 3) {
                $head = substr($int, 0, -3);
                $tail = substr($int, -3);
                $head = strrev(implode(',', str_split(strrev($head), 2)));
                $int = $head.','.$tail;
            }
        } else {
            $int = strrev(implode(',', str_split(strrev($int), 3)));
        }

        return ($negative ? '-' : '').$int.($frac !== '' ? '.'.$frac : '');
    }

    /** The fixed decimal scale — the concrete field supplies it. */
    abstract public function scale(): int;
}
