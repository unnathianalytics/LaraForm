<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: The multi-line text input. ->rows() sets the visible height.
 *
 * Why:  Inside an Enter-advance form a textarea keeps Enter for newlines — Ctrl+Enter is the
 *       advance gesture here (the JS flow module handles the split), so long-text entry and
 *       the serpentine field flow coexist.
 *
 * When: Notes, addresses, descriptions.
 */
final class TextareaField extends Field
{
    protected int $rows = 3;

    public function rows(int $rows): static
    {
        $this->rows = max(1, $rows);

        return $this;
    }

    public function getRows(): int
    {
        return $this->rows;
    }

    protected function implicitRules(): array
    {
        return ['string'];
    }

    public function viewName(): string
    {
        return 'textarea';
    }
}
