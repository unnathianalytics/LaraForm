<?php

declare(strict_types=1);

namespace LaraForm;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use LaraForm\Components\Component;
use LaraForm\Fields\Field;

/**
 * What: A fluent, package-rendered modal — the <dialog> a field's (or a laragrid
 *       column's) forward Enter commit hands off to. Declares its content as ordered
 *       SLOTS: LaraForm fields, any Htmlable, escaped strings, lazy blade partials
 *       (->view()) and Livewire mounts (->livewire()). Attach it via
 *       Field::opensPanel(Panel::make(...)); Form renders it INSIDE the <form>, so the
 *       panel's fields post with the request and old()/$errors work unchanged.
 *
 * Why:  Busy-style entry pauses a flow for a focused sub-task (per-line descriptions,
 *       additional fields) and resumes exactly where it left off. The JS driver owns the
 *       open/close/resume choreography for BOTH event families — lf:panel (form fields)
 *       and lgrid:panel (laragrid columns) — so one declared panel serves either caller.
 *       Content is slots rather than fields-only so a datagrid, a partial, or any HTML
 *       can ride inside without the package knowing about it.
 *
 * When: Item description popups, additional-detail dialogs, an items grid mid-voucher.
 *       Host-owned modals (string ->opensPanel('name')) remain first-class for anything
 *       this shape doesn't fit.
 */
final class Panel extends Component
{
    /**
     * Ordered content slots: ['type' => 'render', 'content' => Field|Htmlable|string]
     * for ready content, or lazy ['type' => 'view'|'livewire', ...] entries resolved
     * at render time.
     *
     * @var list<array<string, mixed>>
     */
    protected array $slots = [];

    protected ?string $title = null;

    /** Done button label, else config laraform.panel.done. */
    protected ?string $doneLabel = null;

    /** Footer hint, else config laraform.panel.hint; '' hides it. */
    protected ?string $hint = null;

    /** CSS width for the dialog (--lf-panel-width), or null for the theme default. */
    protected ?string $width = null;

    /** Slots resolved for the current render — see renderedSlots(). @var list<HtmlString>|null */
    private ?array $resolvedSlots = null;

    /**
     * @param  string  $name  The panel identity — what Field::opensPanel() /
     *                        DateColumn-style lgrid:panel events address it by.
     */
    final public function __construct(public readonly string $name)
    {
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function title(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /** Override the Done button label (default from config laraform.panel.done). */
    public function doneLabel(string $label): static
    {
        $this->doneLabel = $label;

        return $this;
    }

    /** Override the footer hint (default from config laraform.panel.hint); '' hides it. */
    public function hint(string $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    /** Dialog width as any CSS length ('28rem', '72rem', '90vw'). */
    public function width(string $width): static
    {
        $this->width = $width;

        return $this;
    }

    /**
     * Append a batch of content slots — LaraForm fields, Htmlables, or plain strings
     * (escaped). Sugar for repeated ->slot() calls.
     *
     * @param  list<Field|Htmlable|string>  $items
     */
    public function fields(array $items): static
    {
        foreach ($items as $item) {
            $this->slot($item);
        }

        return $this;
    }

    /** Append one content slot: a Field, any Htmlable (raw), or a plain string (escaped). */
    public function slot(Field|Htmlable|string $content): static
    {
        return $this->pushSlot(['type' => 'render', 'content' => $content]);
    }

    /** Append a blade partial slot, resolved lazily at render time. */
    public function view(string $view, array $data = []): static
    {
        return $this->pushSlot(['type' => 'view', 'view' => $view, 'data' => $data]);
    }

    /**
     * Append a Livewire component slot (e.g. a laragrid grid), mounted lazily at render
     * time. Sugar only — requires livewire/livewire in the host app; ->view() and
     * ->slot() are the framework-agnostic paths.
     */
    public function livewire(string $component, array $params = []): static
    {
        return $this->pushSlot(['type' => 'livewire', 'component' => $component, 'params' => $params]);
    }

    /**
     * Append a slot and drop any resolved-slot cache — later content must still render.
     *
     * @param  array<string, mixed>  $slot
     */
    private function pushSlot(array $slot): static
    {
        $this->slots[] = $slot;
        $this->resolvedSlots = null;

        return $this;
    }

    // ------------------------------------------------------------------ render-time accessors

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDoneLabel(): string
    {
        return $this->doneLabel ?? (string) (config('laraform.panel.done') ?? 'Done');
    }

    public function getHint(): string
    {
        return $this->hint ?? (string) (config('laraform.panel.hint') ?? 'Enter to move down · Esc to close');
    }

    public function getWidth(): ?string
    {
        return $this->width;
    }

    /** The raw slot list, in declaration order. @return list<array<string, mixed>> */
    public function getSlots(): array
    {
        return $this->slots;
    }

    /**
     * Resolve every slot to HTML in declaration order: Fields/Htmlables render as-is,
     * plain strings are escaped, view()/livewire() slots resolve lazily now.
     *
     * @return list<HtmlString>
     */
    public function renderedSlots(): array
    {
        if ($this->resolvedSlots !== null) {
            return $this->resolvedSlots;
        }

        return $this->resolvedSlots = array_map(function (array $slot): HtmlString {
            return match ($slot['type']) {
                'view' => new HtmlString(view($slot['view'], $slot['data'])->render()),
                'livewire' => $this->renderLivewire($slot['component'], $slot['params']),
                default => $slot['content'] instanceof Htmlable
                    ? new HtmlString($slot['content']->toHtml())
                    : new HtmlString(e((string) $slot['content'])),
            };
        }, $this->slots);
    }

    /**
     * Resolve the slots BEFORE handing off to the view, then render.
     *
     * Blade wraps anything thrown inside a view in a ViewException, which would bury the
     * actionable RuntimeException from a ->livewire() slot on an app without Livewire.
     * Resolving here lets that surface to the caller as itself; the view's own
     * renderedSlots() call then reads the memo, so nothing renders twice.
     *
     * The memo is dropped afterwards: resolved slots carry request state (old() input,
     * $errors), so it must never outlive the render that produced it.
     */
    public function toHtml(): string
    {
        $this->renderedSlots();

        try {
            return parent::toHtml();
        } finally {
            $this->resolvedSlots = null;
        }
    }

    public function viewName(): string
    {
        return 'panel';
    }

    protected function viewData(): array
    {
        return ['panel' => $this];
    }

    private function renderLivewire(string $component, array $params): HtmlString
    {
        if (! class_exists(\Livewire\Livewire::class)) {
            throw new \RuntimeException(
                'Panel::livewire() requires livewire/livewire in the host app; use ->view() or ->slot() for non-Livewire content.'
            );
        }

        return new HtmlString(\Illuminate\Support\Facades\Blade::render(
            '@livewire($component, $params)',
            ['component' => $component, 'params' => $params],
        ));
    }
}
