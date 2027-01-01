<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use LaraForm\Panel;
use LaraForm\Support\Concerns\RendersAttributes;

/**
 * What: The abstract base for every form field. Owns the identity + presentation state shared
 *       by all types (name, label, placeholder, help, default value, required/disabled/readonly,
 *       id, free attributes, class hook) and defines the one hook concrete types fill in:
 *       viewName(). Fields render themselves ({!! $field !!} / {{ $field }} both work — Htmlable).
 *
 * Why:  A field is a pure, renderable definition — it holds no request state of its own and
 *       resolves old() input at render time, so a failed validation round-trip repopulates
 *       every field with zero wiring. Concentrating the common fluent surface here keeps the
 *       concrete types tiny (just their defaults, their extra chains, and their view name),
 *       which is what makes adding a field "a new class" — the laragrid Column discipline.
 *
 * When: Extended by the v1 field set (Text/Textarea/Select/SearchSelect/MultiSelect/Date/
 *       Money/Integer/Checkbox/CheckboxGroup/Radio/Toggle); each instance is created via
 *       ::make() and rendered directly in Blade or through Form.
 */
abstract class Field implements Htmlable
{
    use RendersAttributes;

    protected ?string $label = null;

    protected ?string $placeholder = null;

    /** Help text rendered under the control (wired to aria-describedby). */
    protected ?string $help = null;

    /** The initial value when no old() input exists (create-vs-edit seam). */
    protected mixed $default = null;

    protected bool $required = false;

    protected bool $disabled = false;

    protected bool $readonly = false;

    protected bool $autofocus = false;

    /** Explicit element id, or null to derive one from the name. */
    protected ?string $id = null;

    /** Memoized htmlId()/stateKey() — pure functions of $name, but called 3-4x per render. */
    private ?string $resolvedHtmlId = null;

    private ?string $resolvedStateKey = null;

    /** Extra class appended to the field WRAPPER (the per-field styling hook). */
    protected string $wrapperClass = '';

    /** Extra class appended to the CONTROL element. */
    protected string $controlClass = '';

    /**
     * Explicit Laravel validation rules for this field — merged after the field's
     * implicit type rules into Form::rules(). Accepts a pipe string or an array
     * (Rule objects welcome).
     *
     * @var list<mixed>
     */
    protected array $rules = [];

    /**
     * The panel a forward Enter commit on this field hands off to, or null when the commit
     * advances normally: a NAME (host-owned modal — the host listens for the bubbling
     * `lf:panel` event `{panel, name, resume}` and resumes via `detail.resume()` /
     * `lf:panel-done`) or a Panel OBJECT (package-rendered <dialog>, driven end-to-end by
     * the shipped JS). The laragrid Column::opensPanel() contract, at form scope.
     */
    protected string|\LaraForm\Panel|null $opensPanel = null;

    /**
     * @param  string  $name  The input name posted to the server; also the field's identity
     *                        for old() repopulation and $errors lookup.
     */
    final public function __construct(public readonly string $name)
    {
        $this->configureDefaults();
    }

    /**
     * @param  string  $name  The input name posted to the server.
     */
    public static function make(string $name): static
    {
        return new static($name);
    }

    /** Concrete types seed their type-specific defaults here (runs from the constructor). */
    protected function configureDefaults(): void
    {
        //
    }

    /** The blade view under resources/views/fields/ this field renders through. */
    abstract public function viewName(): string;

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** Help text under the control — announced to screen readers via aria-describedby. */
    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    /** The initial value when the request carries no old() input. */
    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    public function readonly(bool $readonly = true): static
    {
        $this->readonly = $readonly;

        return $this;
    }

    public function autofocus(bool $autofocus = true): static
    {
        $this->autofocus = $autofocus;

        return $this;
    }

    /** Explicit element id (else one is derived from the name: user[email] → lf-user-email). */
    public function id(string $id): static
    {
        $this->id = $id;
        $this->resolvedHtmlId = null; // the derived id is no longer authoritative

        return $this;
    }

    /** Extra class on the field wrapper (layout: widths, spans, spacing). */
    public function class(string $class): static
    {
        $this->wrapperClass = trim($this->wrapperClass.' '.$class);

        return $this;
    }

    /** Extra class on the control element itself. */
    public function controlClass(string $class): static
    {
        $this->controlClass = trim($this->controlClass.' '.$class);

        return $this;
    }

    /**
     * Laravel validation rules for this field: ->rules('min:3|max:50') or
     * ->rules(['min:3', Rule::exists(...)]). Merged with the implicit type rules
     * (numeric, date_format, in:options, ...) by Form::rules()/validate().
     *
     * @param  string|array<int, mixed>  $rules
     */
    public function rules(string|array $rules): static
    {
        $this->rules = array_merge($this->rules, is_string($rules) ? explode('|', $rules) : array_values($rules));

        return $this;
    }

    /**
     * Hand a forward Enter commit on this field to a panel instead of advancing. Pass a
     * NAME to keep the modal host-owned (listen for `lf:panel`), or a Panel object to let
     * the package render and drive the <dialog> — Form renders it inside the <form>, so
     * the panel's fields post with the request.
     */
    public function opensPanel(string|Panel|null $panel): static
    {
        $this->opensPanel = $panel;

        return $this;
    }

    /** The panel NAME this field opens (from either declaration shape), or null. */
    public function getOpensPanel(): ?string
    {
        return $this->opensPanel instanceof Panel ? $this->opensPanel->name : $this->opensPanel;
    }

    /** The Panel OBJECT to auto-render (Form picks it up), or null when host-owned/none. */
    public function getPanel(): ?Panel
    {
        return $this->opensPanel instanceof Panel ? $this->opensPanel : null;
    }

    // ------------------------------------------------------------------ render-time accessors

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getPlaceholder(): ?string
    {
        return $this->placeholder;
    }

    public function getHelp(): ?string
    {
        return $this->help;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    public function isReadonly(): bool
    {
        return $this->readonly;
    }

    public function hasAutofocus(): bool
    {
        return $this->autofocus;
    }

    public function getWrapperClass(): string
    {
        return $this->wrapperClass;
    }

    public function getControlClass(): string
    {
        return $this->controlClass;
    }

    /**
     * The control element id: the explicit one, else derived from the name. Memoized —
     * Str::slug() transliterates and runs regexes, and the views ask for the id from the
     * field template plus both partials on every single render.
     */
    public function htmlId(): string
    {
        return $this->resolvedHtmlId
            ??= $this->id ?? 'lf-'.Str::slug(str_replace(['[', ']'], ['-', ''], $this->name));
    }

    /**
     * The old()/$errors key for this input name: bracket notation → dot notation
     * (user[email] → user.email), so array inputs repopulate and error correctly.
     */
    public function stateKey(): string
    {
        return $this->resolvedStateKey
            ??= rtrim(str_replace(['[', ']'], ['.', ''], $this->name), '.');
    }

    /**
     * The value the control renders: old() input when the request carries it (failed
     * validation round-trip), else the declared default. Concrete types with a canonical
     * vs display split (date, money) override displayValue() instead.
     */
    public function resolveValue(): mixed
    {
        return old($this->stateKey(), $this->default);
    }

    /** The display text for the visible control — types with canonical values override. */
    public function displayValue(): string
    {
        $value = $this->resolveValue();

        return $value === null ? '' : (string) $value;
    }

    /**
     * The free extra attributes as a rendered, escaped HTML string, plus the panel
     * handoff hook when the field declares one.
     * true → bare attribute, false/null → omitted.
     */
    public function extraAttributes(): HtmlString
    {
        $attributes = $this->attributes;
        if ($this->opensPanel !== null) {
            $attributes['data-lf-panel'] = $this->getOpensPanel();
        }

        return new HtmlString($this->renderAttributes($attributes));
    }

    /**
     * The first validation error for this field, or null. Reads the view-shared error bag
     * (absent outside a request with the session middleware — then there is no error).
     */
    public function errorMessage(): ?string
    {
        $bag = view()->shared('errors');

        if (! $bag instanceof ViewErrorBag) {
            return null;
        }

        return $bag->first($this->stateKey()) ?: null;
    }

    /**
     * The state + a11y attributes every control view spelled out as the same ten Blade
     * conditionals: placeholder, required/disabled/readonly/autofocus, aria-invalid,
     * aria-describedby, and the free ->attributes(). Attribute ORDER matches what the
     * hand-written blocks emitted.
     *
     * $error and $describedBy come from the render state the view already received, so
     * nothing recomputes the error lookup per attribute.
     *
     * @param  array<string, string|bool|int|float|null>  $extra  type-specific attributes, rendered first
     */
    public function controlAttributes(array $extra = [], ?string $error = null, string $describedBy = ''): HtmlString
    {
        $attributes = $extra + [
            'placeholder' => $this->placeholder,
            'required' => $this->required,
            'disabled' => $this->disabled,
            'readonly' => $this->readonly,
            'autofocus' => $this->autofocus,
            'aria-invalid' => $error !== null ? 'true' : null,
            'aria-describedby' => $describedBy !== '' ? $describedBy : null,
        ];

        return new HtmlString($this->renderAttributes($attributes).$this->renderAttributes($this->panelAttributes()));
    }

    /** The free ->attributes() plus the panel handoff hook. @return array<string, mixed> */
    private function panelAttributes(): array
    {
        $attributes = $this->attributes;
        if ($this->opensPanel !== null) {
            $attributes['data-lf-panel'] = $this->getOpensPanel();
        }

        return $attributes;
    }

    /**
     * Everything a field view and its partials need, computed ONCE per render: the error
     * message, the element id, the aria-describedby wiring and the configured class hooks.
     *
     * Each view used to rebuild this inline — twelve copies of the same four lines — which
     * also meant the error bag was queried and `laraform.classes` resolved several times
     * per field. Blade @include inherits this data, so the partials read it for free.
     *
     * @return array<string, mixed>
     */
    protected function renderState(): array
    {
        $error = $this->errorMessage();
        $id = $this->htmlId();

        return [
            'field' => $this,
            'error' => $error,
            'id' => $id,
            'describedBy' => trim(($this->help !== null ? $id.'-help ' : '').($error !== null ? $id.'-error' : '')),
            'classes' => (array) config('laraform.classes', []),
        ];
    }

    /**
     * The full rule list for this field: presence (required/nullable, unless declared
     * explicitly) + the type's implicit rules + the explicit ->rules().
     *
     * @return list<mixed>
     */
    public function getRules(): array
    {
        return [...$this->presenceRules(), ...$this->implicitRules(), ...$this->rules];
    }

    /**
     * name => rules entries this field contributes to Form::rules(). Array-posting
     * fields (multi select, checkbox group) override to add their `name.*` member rule.
     *
     * @return array<string, list<mixed>>
     */
    public function ruleEntries(): array
    {
        return [$this->stateKey() => $this->getRules()];
    }

    /** required/nullable — skipped when the author declared either explicitly. @return list<string> */
    protected function presenceRules(): array
    {
        $explicit = array_filter($this->rules, 'is_string');
        if (in_array('required', $explicit, true) || in_array('nullable', $explicit, true)) {
            return [];
        }

        return [$this->required ? 'required' : 'nullable'];
    }

    /** The type's own rules (numeric, date_format:..., in:options, ...). @return list<mixed> */
    protected function implicitRules(): array
    {
        return [];
    }

    /** Extra data for this field's blade view. @return array<string, mixed> */
    protected function viewData(): array
    {
        return [];
    }

    public function toHtml(): string
    {
        return view('laraform::fields.'.$this->viewName(), $this->renderState() + $this->viewData())->render();
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
