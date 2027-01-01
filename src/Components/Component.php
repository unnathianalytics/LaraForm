<?php

declare(strict_types=1);

namespace LaraForm\Components;

use Illuminate\Contracts\Support\Htmlable;
use LaraForm\Support\Concerns\RendersAttributes;

/**
 * What: The abstract base for LaraForm's non-field building blocks — Panel today;
 *       Toolbar, StatusBar and Tabs tomorrow. Owns the shared chrome surface (free
 *       attributes, a class hook) and the render plumbing: viewName() resolved in the
 *       laraform:: view namespace, Htmlable + __toString rendering.
 *
 * Why:  Fields answer to Fields\Field; everything else a form is built FROM answers to
 *       one small base with the same fluent discipline, so adding a component stays
 *       "a new class + a view" — the laragrid rule. Views live in the laraform::
 *       namespace, so every component is publishable/overridable like the field views.
 *
 * When: Extended by Panel. Apps can extend it too: subclass, point viewName() at a view
 *       published into resources/views/vendor/laraform/, render anywhere ({!! $c !!}).
 */
abstract class Component implements Htmlable
{
    use RendersAttributes;

    /** Extra class appended to the component root — the per-instance styling hook. */
    protected string $class = '';

    /** The blade view (under the laraform:: namespace) this component renders through. */
    abstract public function viewName(): string;

    /** Extra class on the component root. */
    public function class(string $class): static
    {
        $this->class = trim($this->class.' '.$class);

        return $this;
    }

    public function getClass(): string
    {
        return $this->class;
    }

    /** The data handed to the component's view. @return array<string, mixed> */
    protected function viewData(): array
    {
        return [];
    }

    public function toHtml(): string
    {
        return view('laraform::'.$this->viewName(), $this->viewData())->render();
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
