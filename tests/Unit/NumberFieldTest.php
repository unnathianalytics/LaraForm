<?php

declare(strict_types=1);

use LaraForm\Fields\IntegerField;
use LaraForm\Fields\MoneyField;

it('renders plain grouping at the configured scale', function () {
    $field = MoneyField::make('amount')->default('1234567.891');

    expect($field->rawValue())->toBe('1234567.89')
        ->and($field->displayValue())->toBe('1,234,567.89');
});

it('renders indian grouping (12,34,567)', function () {
    $field = MoneyField::make('amount')->indian()->default(1234567);

    expect($field->displayValue())->toBe('12,34,567.00');
});

it('strips grouping from an old() round-trip shape', function () {
    $field = MoneyField::make('amount')->default('12,34,567.89')->indian();

    expect($field->rawValue())->toBe('1234567.89');
});

it('rounds half-up at scale', function () {
    $field = MoneyField::make('amount')->decimals(2)->default('10.005');

    expect($field->rawValue())->toBe('10.01');
});

it('keeps blanks blank — never coerces empty to zero at render', function () {
    $field = MoneyField::make('amount');

    expect($field->rawValue())->toBe('')
        ->and($field->displayValue())->toBe('');
});

it('handles negatives with grouping', function () {
    $field = MoneyField::make('amount')->default(-1234567.5);

    expect($field->displayValue())->toBe('-1,234,567.50');
});

it('integer fields are scale zero', function () {
    $field = IntegerField::make('qty')->default('1234.6');

    expect($field->scale())->toBe(0)
        ->and($field->rawValue())->toBe('1235')
        ->and($field->displayValue())->toBe('1,235');
});
