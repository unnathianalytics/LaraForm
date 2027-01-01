<?php

declare(strict_types=1);

use LaraForm\Fields\SelectField;

it('normalises an assoc map to value/label pairs', function () {
    $field = SelectField::make('uom')->options(['kg' => 'Kilograms', 'pcs' => 'Pieces']);

    expect($field->getOptions())->toBe([
        ['value' => 'kg', 'label' => 'Kilograms'],
        ['value' => 'pcs', 'label' => 'Pieces'],
    ]);
});

it('keeps integer keys as the values (the pluck(name, id) shape)', function () {
    $field = SelectField::make('customer')->options([1 => 'Aarav', 7 => 'Bhavna']);

    expect($field->getOptions())->toBe([
        ['value' => '1', 'label' => 'Aarav'],
        ['value' => '7', 'label' => 'Bhavna'],
    ])->and($field->optionValues())->toBe(['1', '7']);
});

it('normalises a scalar list (value === label)', function () {
    $field = SelectField::make('uom')->options(['kg', 'pcs']);

    expect($field->getOptions())->toBe([
        ['value' => 'kg', 'label' => 'kg'],
        ['value' => 'pcs', 'label' => 'pcs'],
    ]);
});

it('treats a 0-indexed sequential map as a scalar list', function () {
    // The boundary of the integer-key rule. PHP casts '0'/'1' string keys to integers, so
    // ['0' => 'Cash', '1' => 'UPI'] IS a list and is indistinguishable from ['Cash', 'UPI'] —
    // there is no key shape that expresses 0/1 VALUES. Explicit pairs are the way.
    expect(SelectField::make('mode')->options(['Cash', 'UPI'])->optionValues())
        ->toBe(['Cash', 'UPI']);

    expect(SelectField::make('mode')->options(['0' => 'Cash', '1' => 'UPI'])->optionValues())
        ->toBe(['Cash', 'UPI']);

    expect(SelectField::make('mode')->options([
        ['value' => '0', 'label' => 'Cash'],
        ['value' => '1', 'label' => 'UPI'],
    ])->optionValues())->toBe(['0', '1']);

    // Auto-increment ids start at 1, so the pluck shape is a map and keeps its keys.
    expect(SelectField::make('c')->options([1 => 'Aarav', 2 => 'Bhavna'])->optionValues())
        ->toBe(['1', '2']);
});

it('normalises {value, label} entries with label fallback', function () {
    $field = SelectField::make('uom')->options([
        ['value' => 'kg', 'label' => 'Kilograms'],
        ['value' => 'pcs'],
    ]);

    expect($field->getOptions())->toBe([
        ['value' => 'kg', 'label' => 'Kilograms'],
        ['value' => 'pcs', 'label' => 'pcs'],
    ])->and($field->optionValues())->toBe(['kg', 'pcs']);
});
