<?php

declare(strict_types=1);

use LaraForm\Fields\DateField;

it('formats an ISO default through the display pattern', function () {
    $field = DateField::make('from_date')->default('2026-12-31');

    expect($field->displayValue())->toBe('31-12-2026')
        ->and($field->canonicalValue())->toBe('2026-12-31');
});

it('supports custom display patterns including month names', function () {
    $field = DateField::make('from_date')->default('2026-12-31')->displayFormat('d/M/Y');

    expect($field->displayValue())->toBe('31/Dec/2026');
});

it('accepts a d-m-Y canonical shape', function () {
    $field = DateField::make('from_date')->default('31-12-2026');

    expect($field->displayValue())->toBe('31-12-2026');
});

it('passes unparseable values through raw — display must not break render', function () {
    $field = DateField::make('from_date')->default('not-a-date');

    expect($field->displayValue())->toBe('not-a-date');
});

it('formats DateTime defaults through the value format', function () {
    $field = DateField::make('from_date')->default(new DateTimeImmutable('2026-04-01'));

    expect($field->canonicalValue())->toBe('2026-04-01')
        ->and($field->displayValue())->toBe('01-04-2026');
});

it('rejects impossible dates as display parts', function () {
    $field = DateField::make('from_date')->default('2026-02-30');

    // Invalid parts → raw passthrough, never a silent guess.
    expect($field->displayValue())->toBe('2026-02-30');
});

it('resolves the FY start year from an explicit pin', function () {
    $field = DateField::make('from_date')->financialYear(4, 2025);

    expect($field->getFyStartMonth())->toBe(4)
        ->and($field->resolvedFyStartYear())->toBe(2025);
});

it('disables FY inference by default (neutral calendar parsing)', function () {
    $field = DateField::make('from_date');

    expect($field->getFyStartMonth())->toBeNull()
        ->and($field->resolvedFyStartYear())->toBeNull();
});

it('emits the strict canonical validation rule', function () {
    expect(DateField::make('from_date')->rule())->toBe('date_format:Y-m-d');
});
