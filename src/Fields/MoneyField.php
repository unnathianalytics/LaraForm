<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\FormatsNumbers;

/**
 * What: The fixed-scale amount field. A masked text input (inputMode=decimal — never
 *       type=number) accepting digits, one decimal point, grouping commas and a leading
 *       minus; on Enter/blur the value rounds half-up at ->decimals() and the display snaps
 *       to grouped text ('plain' 1,234,567.00 or ->indian() 12,34,567.00). A hidden input
 *       posts the raw fixed-scale string.
 *
 * Why:  type=number fights grouping, partial input and Indian digit grouping (the laragrid
 *       NumberEditor lesson, plan G2); masked text + one shared parse path behaves
 *       predictably for typing AND paste. Precision rides a fixed-scale STRING, never a
 *       float.
 *
 * When: Amounts, rates, prices — anything money-shaped.
 */
final class MoneyField extends Field
{
    use FormatsNumbers;

    protected ?int $decimals = null;

    public function decimals(int $decimals): static
    {
        $this->decimals = max(0, $decimals);

        return $this;
    }

    public function scale(): int
    {
        return $this->decimals ?? (int) (config('laraform.number.decimals') ?? 2);
    }

    protected function implicitRules(): array
    {
        return $this->numericRules('numeric');
    }

    public function viewName(): string
    {
        return 'number';
    }
}
