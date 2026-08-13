<?php

declare(strict_types=1);

use LaraForm\Fields\HiddenField;
use LaraForm\Form;

it('renders a bare hidden input — no wrapper, no label', function () {
    $html = HiddenField::make('company_id')->default(42)->toHtml();

    expect($html)
        ->toContain('type="hidden"')
        ->toContain('name="company_id"')
        ->toContain('value="42"')
        ->toContain('id="lf-company-id"')
        ->not->toContain('lf-field')
        ->not->toContain('<label');
});

it('carries extra attributes and contributes rules like any field', function () {
    $field = HiddenField::make('mode')->default('pos')->required()->rules('in:pos,web');

    expect($field->toHtml())->toContain('name="mode"')
        ->and($field->getRules())->toBe(['required', 'in:pos,web']);

    expect(Form::make()->fields([$field])->rules())->toHaveKey('mode');
});
