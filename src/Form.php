<?php

declare(strict_types=1);

namespace LaraForm;

use Illuminate\Contracts\Support\Htmlable;
use LaraForm\Fields\Field;

/**
 * What: The form wrapper — collects Field definitions and renders the <form> with CSRF,
 *       method spoofing, the Enter-advance data contract, and a submit button. Fields can
 *       equally render standalone inside any hand-written <form data-lf-form>; Form exists
 *       for the common case where the whole form is declared fluently in the controller
 *       or component class.
 *
 * Why:  Behaviour is controlled in the definition (the laragrid rule): the blade side is
 *       one {!! $form !!}. Enter-advance is a FORM-level concern (focus order spans fields),
 *       so its switches live here and travel as data attributes the flow module reads.
 *
 * When: Form::make()->action(route('invoices.store'))->fields([...]) in a controller,
 *       rendered with {!! $form !!}.
 */
class Form implements Htmlable
{
    /** @var list<Field> */
    protected array $fields = [];

    protected string $action = '';

    protected string $method = 'POST';

    /** The submit button label, or null to render no button. */
    protected ?string $submitLabel = 'Save';

    protected ?bool $enterAdvance = null;

    /** 'submit' | 'stay' — Enter behaviour on the last field, else config. */
    protected ?string $enterOnLast = null;

    protected ?string $id = null;

    /** Free extra attributes for the <form> element. @var array<string, string|bool> */
    protected array $attributes = [];

    public static function make(): static
    {
        return new static;
    }

    /** @param  list<Field>  $fields */
    public function fields(array $fields): static
    {
        $this->fields = array_merge($this->fields, $fields);

        return $this;
    }

    public function action(string $action): static
    {
        $this->action = $action;

        return $this;
    }

    /** GET/POST post natively; PUT/PATCH/DELETE render a POST + _method spoof. */
    public function method(string $method): static
    {
        $this->method = strtoupper($method);

        return $this;
    }

    /** The submit button label — or false to render no button (host renders its own). */
    public function submit(string|false $label): static
    {
        $this->submitLabel = $label === false ? null : $label;

        return $this;
    }

    /** Override config('laraform.enter_advance') for this form. */
    public function enterAdvance(bool $enabled = true): static
    {
        $this->enterAdvance = $enabled;

        return $this;
    }

    /** Enter on the LAST field: 'submit' or 'stay' — overrides config('laraform.enter_on_last'). */
    public function enterOnLast(string $behaviour): static
    {
        $this->enterOnLast = $behaviour === 'stay' ? 'stay' : 'submit';

        return $this;
    }

    public function id(string $id): static
    {
        $this->id = $id;

        return $this;
    }

    /** @param  array<string, string|bool|int|float|null>  $attributes */
    public function attributes(array $attributes): static
    {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    // ------------------------------------------------------------------ render-time accessors

    /** @return list<Field> */
    public function getFields(): array
    {
        return $this->fields;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    /** The wire method for the <form> attribute (spoofed methods post as POST). */
    public function formMethod(): string
    {
        return in_array($this->method, ['GET', 'POST'], true) ? $this->method : 'POST';
    }

    /** The spoofed method (_method hidden input), or null when none is needed. */
    public function spoofedMethod(): ?string
    {
        return in_array($this->method, ['GET', 'POST'], true) ? null : $this->method;
    }

    public function needsCsrf(): bool
    {
        return $this->formMethod() === 'POST';
    }

    public function getSubmitLabel(): ?string
    {
        return $this->submitLabel;
    }

    public function enterAdvanceEnabled(): bool
    {
        return $this->enterAdvance ?? (bool) config('laraform.enter_advance', true);
    }

    public function enterOnLastBehaviour(): string
    {
        return $this->enterOnLast ?? (string) (config('laraform.enter_on_last') ?? 'submit');
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * The distinct Panel objects attached to this form's fields via ->opensPanel(Panel),
     * deduped by name — rendered as <dialog> hosts INSIDE the <form> so panel fields
     * post with the request.
     *
     * @return list<Panel>
     */
    public function panels(): array
    {
        $panels = [];

        foreach ($this->fields as $field) {
            $panel = $field->getPanel();
            if ($panel !== null && ! isset($panels[$panel->name])) {
                $panels[$panel->name] = $panel;
            }
        }

        return array_values($panels);
    }

    /**
     * The aggregated Laravel validation rules for the whole form: every field's
     * presence + implicit type rules + explicit ->rules(), INCLUDING fields inside
     * attached panels (they post with the form) and array-member entries
     * (tags.* => in:...). Feed straight to $request->validate(), or merge app rules
     * on top before validating.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->allFields() as $field) {
            foreach ($field->ruleEntries() as $key => $entry) {
                $rules[$key] = isset($rules[$key]) ? array_merge($rules[$key], $entry) : $entry;
            }
        }

        return $rules;
    }

    /**
     * Validate the request against rules(), with optional app-specific additions:
     * $data = $form->validate($request, ['city' => [Rule::in($cities)]]).
     *
     * @param  array<string, list<mixed>>  $extra  appended per key after the field rules
     * @return array<string, mixed>  the validated data
     */
    public function validate(\Illuminate\Http\Request $request, array $extra = []): array
    {
        $rules = $this->rules();

        foreach ($extra as $key => $entry) {
            $rules[$key] = isset($rules[$key])
                ? array_merge($rules[$key], array_values((array) $entry))
                : array_values((array) $entry);
        }

        return $request->validate($rules);
    }

    /**
     * Every field that posts with this form: the declared ones plus Field slots
     * inside attached panels.
     *
     * @return list<Field>
     */
    protected function allFields(): array
    {
        $all = $this->fields;

        foreach ($this->panels() as $panel) {
            foreach ($panel->getSlots() as $slot) {
                if (($slot['content'] ?? null) instanceof Field) {
                    $all[] = $slot['content'];
                }
            }
        }

        return $all;
    }

    /** The free extra attributes as a rendered, escaped HTML string. */
    public function extraAttributes(): \Illuminate\Support\HtmlString
    {
        $html = '';

        foreach ($this->attributes as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $html .= $value === true
                ? ' '.e($key)
                : ' '.e($key).'="'.e((string) $value).'"';
        }

        return new \Illuminate\Support\HtmlString($html);
    }

    public function toHtml(): string
    {
        return view('laraform::form', ['form' => $this])->render();
    }

    public function __toString(): string
    {
        return $this->toHtml();
    }
}
