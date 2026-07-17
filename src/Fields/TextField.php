<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: The plain text input. Supports the common single-line HTML types (text/email/password/
 *       url/tel), a maxlength, and an optional case transform (->upper()/->lower()) applied
 *       live as the operator types — the Busy-style forced-case entry.
 *
 * Why:  One class covers every "just a text box" need; the type stays an attribute rather than
 *       five near-identical classes. The case transform lives on the client (instant feedback)
 *       and should be paired with a server-side normalisation in the host's FormRequest.
 *
 * When: Names, codes, emails, references — the default field for anything typed.
 */
final class TextField extends Field
{
    protected string $type = 'text';

    protected ?int $maxlength = null;

    protected ?int $minlength = null;

    /** 'upper' | 'lower' | null — live client-side case transform. */
    protected ?string $transform = null;

    /** One of: text, email, password, url, tel, search. */
    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function email(): static
    {
        return $this->type('email');
    }

    public function password(): static
    {
        return $this->type('password');
    }

    /**
     * Maximum character length — the maxlength attribute + a max: rule. PHP method
     * names are case-insensitive, so ->maxLength(8) dispatches here too.
     */
    public function maxlength(int $maxlength): static
    {
        $this->maxlength = $maxlength;

        return $this;
    }

    /** Minimum character length — gated client-side at Enter + a min: rule. */
    public function minLength(int $length): static
    {
        $this->minlength = max(0, $length);

        return $this;
    }

    /** Force typed text to UPPERCASE as it is entered. */
    public function upper(): static
    {
        $this->transform = 'upper';

        return $this;
    }

    /** Force typed text to lowercase as it is entered. */
    public function lower(): static
    {
        $this->transform = 'lower';

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getMaxlength(): ?int
    {
        return $this->maxlength;
    }

    public function getMinlength(): ?int
    {
        return $this->minlength;
    }

    public function getTransform(): ?string
    {
        return $this->transform;
    }

    protected function implicitRules(): array
    {
        $rules = ['string'];
        if ($this->type === 'email') {
            $rules[] = 'email';
        }
        if ($this->minlength !== null) {
            $rules[] = 'min:'.$this->minlength;
        }
        if ($this->maxlength !== null) {
            $rules[] = 'max:'.$this->maxlength;
        }

        return $rules;
    }

    public function viewName(): string
    {
        return 'text';
    }
}
