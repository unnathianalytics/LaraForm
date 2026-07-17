<?php

declare(strict_types=1);

use LaraForm\Fields\YesNoField;

it('resolves the YnCast truthy set to Y', function (mixed $default) {
    expect(YesNoField::make('taxable')->default($default)->displayValue())->toBe('Y');
})->with(['y', 'Y', 'yes', '1', 'true', 'on', true, 1]);

it('resolves everything else to N', function (mixed $default) {
    expect(YesNoField::make('taxable')->default($default)->displayValue())->toBe('N');
})->with(['n', 'N', 'no', '0', 'x', false, 0]);

it('stays unanswered when blank', function () {
    $field = YesNoField::make('taxable');

    expect($field->isYes())->toBeNull()
        ->and($field->displayValue())->toBe('')
        ->and($field->postedValue())->toBe('');
});

it('posts 1/0 through the hidden input', function () {
    expect(YesNoField::make('t')->default('y')->postedValue())->toBe('1')
        ->and(YesNoField::make('t')->default('n')->postedValue())->toBe('0');
});
