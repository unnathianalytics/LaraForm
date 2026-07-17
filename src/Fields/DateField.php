<?php

declare(strict_types=1);

namespace LaraForm\Fields;

/**
 * What: The Busy-style date field. The operator types freeform (`31/12`, `31.12.26`, `311226`,
 *       any separator, compact digits, 2-digit years); on Enter/blur the client parser resolves
 *       it, the visible box SNAPS to the display pattern (default d-m-Y), and a hidden input
 *       carries the canonical value (default Y-m-d) to the server. Unparseable non-empty text
 *       refuses the advance and marks the field invalid — forced-entry discipline. No calendar
 *       panel: keyboard-first, exactly the laragrid DateColumn/DateEditor model.
 *
 * Why:  Dates travel the wire canonical and only become the display pattern at paint time; the
 *       fuzzy parse lives in ONE place (the shared JS parser, a verbatim port of laragrid's
 *       shared/date.js) so the two packages resolve typed dates identically. Financial-year
 *       year-inference is OPT-IN (config laraform.date.fy_start_month, or per field via
 *       ->financialYear()); the neutral default parses plain calendar dates. The server guard
 *       is a strict date_format rule — never a second fuzzy parser.
 *
 * When: Invoice date, delivery date — any date an operator types at speed.
 */
final class DateField extends Field
{
    /** Display pattern override (PHP date() tokens d, m, Y, M), else config laraform.date.display. */
    protected ?string $displayFormat = null;

    /**
     * 1-indexed month the financial year starts, or null when FY year-inference is disabled
     * (plain calendar parsing). Seeded from config('laraform.date.fy_start_month') — which
     * ships null — and overridable per field via ->financialYear().
     */
    protected ?int $fyStartMonth = null;

    /** Calendar year the current FY starts in; null = inferred from today at render time. */
    protected ?int $fyStartYear = null;

    protected function configureDefaults(): void
    {
        $month = config('laraform.date.fy_start_month');
        $this->fyStartMonth = $month === null ? null : min(12, max(1, (int) $month));
    }

    /** Override the display pattern (PHP date() syntax; the JS port maps the common tokens). */
    public function displayFormat(string $pattern): static
    {
        $this->displayFormat = $pattern;

        return $this;
    }

    /**
     * Enable financial-year year-inference for typed input missing a year (e.g. `31/12`): the
     * inferred year places the date inside the FY starting at $startMonth. Pass $startYear to
     * pin the window explicitly; null infers it from today.
     */
    public function financialYear(int $startMonth, ?int $startYear = null): static
    {
        $this->fyStartMonth = min(12, max(1, $startMonth));
        $this->fyStartYear = $startYear;

        return $this;
    }

    public function getDisplayFormat(): string
    {
        return $this->displayFormat ?? (string) (config('laraform.date.display') ?? 'd-m-Y');
    }

    /** The canonical posted format — the strict server-side contract. */
    public function getValueFormat(): string
    {
        return (string) (config('laraform.date.value') ?? 'Y-m-d');
    }

    public function getFyStartMonth(): ?int
    {
        return $this->fyStartMonth;
    }

    /**
     * The FY start year for the client parser: the explicit override, else inferred from today
     * (a date in/after the start month belongs to this calendar year's FY, else the previous
     * one) — mirroring the shared client date parser's fallback. Null when FY is disabled.
     */
    public function resolvedFyStartYear(): ?int
    {
        if ($this->fyStartMonth === null) {
            return null;
        }

        if ($this->fyStartYear !== null) {
            return $this->fyStartYear;
        }

        $now = now();

        return $now->month >= $this->fyStartMonth ? $now->year : $now->year - 1;
    }

    /** The validation rule the host should apply — the strict canonical guard. */
    public function rule(): string
    {
        return 'date_format:'.$this->getValueFormat();
    }

    protected function implicitRules(): array
    {
        return [$this->rule()];
    }

    /** The canonical value for the hidden input (old() round-trip or default, normalised to string). */
    public function canonicalValue(): string
    {
        $value = $this->resolveValue();

        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format($this->getValueFormat());
        }

        return (string) $value;
    }

    /**
     * The display text for the visible box: the canonical value rendered through the display
     * pattern. Accepts Y-m-d or d-m-Y canonical shapes (the two laragrid's formatValue emits);
     * anything unrecognised passes through raw — display must not break render.
     */
    public function displayValue(): string
    {
        $canonical = $this->canonicalValue();

        if ($canonical === '') {
            return '';
        }

        $parts = $this->parts($canonical);

        if ($parts === null) {
            return $canonical;
        }

        [$day, $month, $year] = $parts;
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        return (string) preg_replace_callback('/[dmMY]/', function (array $match) use ($day, $month, $year, $months): string {
            return match ($match[0]) {
                'd' => str_pad((string) $day, 2, '0', STR_PAD_LEFT),
                'm' => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
                'M' => $months[$month - 1] ?? '',
                'Y' => (string) $year,
                default => $match[0],
            };
        }, $this->getDisplayFormat());
    }

    /**
     * Split a canonical string into [d, m, Y] or null — ISO first, d-m-Y second.
     *
     * @return array{0: int, 1: int, 2: int}|null
     */
    private function parts(string $value): ?array
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1) {
            return $this->validParts((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $value, $m) === 1) {
            return $this->validParts((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        return null;
    }

    /** @return array{0: int, 1: int, 2: int}|null */
    private function validParts(int $day, int $month, int $year): ?array
    {
        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return [$day, $month, $year];
    }

    public function viewName(): string
    {
        return 'date';
    }
}
