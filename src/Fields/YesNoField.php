<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: The Y/N field — a one-character box the operator types `y` or `n` into (Space and
 *       the Up/Down arrows toggle). The box shows Y or N; a hidden input posts '1'/'0'
 *       ('' when unanswered and no default). The laragrid YesNoColumn/YnCast model as a
 *       form field.
 *
 * Why:  Busy-style entry answers yes/no questions from the keyboard without leaving the
 *       home row — a checkbox needs Space only but reads poorly in dense voucher forms,
 *       and its label sits beside it; a Y/N column keeps the label above like every other
 *       field. The truthy set mirrors YnCast exactly (y/yes/1/true/on → Y) so grids and
 *       forms agree.
 *
 * When: "Taxable?", "Print declaration?" — rapid-fire voucher questions.
 */
final class YesNoField extends Field
{
    /** The resolved answer: true (Y), false (N), or null when unanswered. */
    public function isYes(): ?bool
    {
        $value = $this->resolveValue();

        if ($value === null || $value === '') {
            return null;
        }

        if ($value === true) {
            return true;
        }

        if ($value === false) {
            return false;
        }

        return in_array(strtolower(trim((string) $value)), ['y', 'yes', '1', 'true', 'on'], true);
    }

    /** The visible box text: Y, N, or blank. */
    public function displayValue(): string
    {
        $yes = $this->isYes();

        return $yes === null ? '' : ($yes ? 'Y' : 'N');
    }

    /** The hidden input value: '1', '0', or '' (unanswered). */
    public function postedValue(): string
    {
        $yes = $this->isYes();

        return $yes === null ? '' : ($yes ? '1' : '0');
    }

    protected function implicitRules(): array
    {
        return ['in:0,1'];
    }

    public function viewName(): string
    {
        return 'yesno';
    }
}
