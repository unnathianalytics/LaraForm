<?php

declare(strict_types=1);

namespace LaraForm\Fields;

use LaraForm\Fields\Concerns\HasOptions;

/**
 * What: The searchable picker (combobox): a text input filtering a popup listbox. Options come
 *       from ->options() (embedded, client-filtered) or ->optionsUrl() (remote: the URL is
 *       fetched as ?q=<typed text> and must return JSON [{value, label}] — debounced,
 *       stale-response-safe).
 *
 * Why:  The ARIA combobox pattern is the accessible shape of "type to find": aria-expanded,
 *       aria-activedescendant, arrows move the active option, Enter commits, Esc closes.
 *       The selected VALUE posts through a hidden input while the visible box carries only
 *       the label — the same value/display split as DateField.
 *
 * When: Customers, items, ledgers — any set too large or too tenant-scoped to embed.
 */
final class SearchSelectField extends Field
{
    use HasOptions;

    protected ?string $optionsUrl = null;

    /** App-registered JS search adapter name (LaraForm.registerSearch) — wins over optionsUrl. */
    protected ?string $searchVia = null;

    protected ?int $minChars = null;

    protected ?string $noResultsText = null;

    /** Fetch options remotely: GET {url}?q=<typed text> → JSON [{value, label}]. */
    public function optionsUrl(string $url): static
    {
        $this->optionsUrl = $url;

        return $this;
    }

    /**
     * Search through an app-registered JS adapter instead of a URL:
     * LaraForm.registerSearch('accounts', async (q) => [...]) client-side, then
     * ->searchVia('accounts') here. Keeps tenant scoping and permission gating inside
     * the host (e.g. a Livewire $wire-backed adapter) — no JSON endpoint needed.
     */
    public function searchVia(string $adapter): static
    {
        $this->searchVia = $adapter;

        return $this;
    }

    /** Minimum typed characters before the remote fetch fires (default from config). */
    public function minChars(int $chars): static
    {
        $this->minChars = max(0, $chars);

        return $this;
    }

    /** Override the empty-state popup text (default from config). */
    public function noResults(string $text): static
    {
        $this->noResultsText = $text;

        return $this;
    }

    public function getOptionsUrl(): ?string
    {
        return $this->optionsUrl;
    }

    public function getSearchVia(): ?string
    {
        return $this->searchVia;
    }

    public function getMinChars(): int
    {
        return $this->minChars ?? (int) config('laraform.search_select.min_chars', 0);
    }

    public function getNoResultsText(): string
    {
        return $this->noResultsText ?? (string) config('laraform.search_select.no_results', 'No results found');
    }

    public function getDebounce(): int
    {
        return (int) config('laraform.search_select.debounce', 250);
    }

    /** The label shown for the resolved value (embedded lookup; remote initial labels need ->default(['value' =>, 'label' =>])). */
    public function displayLabel(): string
    {
        $value = $this->resolveValue();

        if (is_array($value)) {
            return (string) ($value['label'] ?? '');
        }

        if ($value === null || $value === '') {
            return '';
        }

        foreach ($this->options as $option) {
            if ($option['value'] === (string) $value) {
                return $option['label'];
            }
        }

        return (string) $value;
    }

    /** The canonical value for the hidden input (unwraps a {value, label} default). */
    public function displayValue(): string
    {
        $value = $this->resolveValue();

        if (is_array($value)) {
            return (string) ($value['value'] ?? '');
        }

        return $value === null ? '' : (string) $value;
    }

    public function viewName(): string
    {
        return 'search-select';
    }
}
