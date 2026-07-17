<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\FormatsNumbers;

/**
 * What: The whole-number field — MoneyField's zero-scale sibling (masked text input, grouped
 *       display, hidden raw value; typed decimals round half-up to an integer on resolve).
 *
 * Why:  Quantities and counts share every behaviour with amounts except the scale; a distinct
 *       class keeps call sites declarative (IntegerField::make('qty') reads as intent), the
 *       laragrid IntegerColumn/DecimalColumn split.
 *
 * When: Quantities, counts, serial numbers typed by hand.
 */
final class IntegerField extends Field
{
    use FormatsNumbers;

    public function scale(): int
    {
        return 0;
    }

    protected function implicitRules(): array
    {
        return $this->numericRules('integer');
    }

    public function viewName(): string
    {
        return 'number';
    }
}
