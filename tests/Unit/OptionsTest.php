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

it('normalises a scalar list (value === label)', function () {
    $field = SelectField::make('uom')->options(['kg', 'pcs']);

    expect($field->getOptions())->toBe([
        ['value' => 'kg', 'label' => 'kg'],
        ['value' => 'pcs', 'label' => 'pcs'],
    ]);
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
