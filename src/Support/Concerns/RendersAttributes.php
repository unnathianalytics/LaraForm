<?php

declare(strict_types=1);

namespace LaraForm\Support\Concerns;

use Illuminate\Support\HtmlString;

/**
 * What: The free-attributes surface shared by every renderable in the package — the
 *       ->attributes() fluent setter and the escaped HTML string it renders to.
 *
 * Why:  Field, Form and Component each carried a byte-identical copy of this pair, so a
 *       fix to the escaping or the boolean-attribute contract had to land in three files
 *       to stay true. One trait makes the contract single-sourced: boolean true renders a
 *       bare attribute, false/null omits it, everything else renders escaped.
 *
 * When: Used by LaraForm\Fields\Field, LaraForm\Form and LaraForm\Components\Component.
 */
trait RendersAttributes
{
    /** Free extra attributes rendered onto the element. @var array<string, string|bool|int|float|null> */
    protected array $attributes = [];

    /**
     * Free extra attributes for the element (data-*, aria-*, min, step, ...).
     * Boolean true renders a bare attribute; false/null omits it.
     *
     * @param  array<string, string|bool|int|float|null>  $attributes
     */
    public function attributes(array $attributes): static
    {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    /**
     * The free extra attributes as a rendered, escaped HTML string.
     * true → bare attribute, false/null → omitted.
     */
    public function extraAttributes(): HtmlString
    {
        return new HtmlString($this->renderAttributes($this->attributes));
    }

    /**
     * Render an attribute map to an escaped HTML fragment (leading space per attribute).
     * Subclasses with extra computed attributes compose through this.
     *
     * @param  array<string, string|bool|int|float|null>  $attributes
     */
    protected function renderAttributes(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $html .= $value === true
                ? ' '.e($key)
                : ' '.e($key).'="'.e((string) $value).'"';
        }

        return $html;
    }
}
