<?php

declare(strict_types=1);

use LaraForm\Fields\CheckboxField;
use LaraForm\Fields\DateField;
use LaraForm\Fields\IntegerField;
use LaraForm\Fields\MoneyField;
use LaraForm\Fields\MultiSelectField;
use LaraForm\Fields\SelectField;
use LaraForm\Fields\TextField;
use LaraForm\Fields\ToggleField;
use LaraForm\Fields\YesNoField;
use LaraForm\Form;
use LaraForm\Panel;

it('builds presence + implicit + explicit rules per field', function () {
    expect(TextField::make('name')->required()->rules('max:255')->getRules())
        ->toBe(['required', 'string', 'max:255']);

    expect(TextField::make('code')->minLength(2)->maxLength(8)->getRules())
        ->toBe(['nullable', 'string', 'min:2', 'max:8']);

    expect(TextField::make('email')->email()->getRules())
        ->toBe(['nullable', 'string', 'email']);

    expect(MoneyField::make('rate')->required()->min(10)->max(99)->getRules())
        ->toBe(['required', 'numeric', 'min:10', 'max:99']);

    expect(IntegerField::make('qty')->min(0)->getRules())
        ->toBe(['nullable', 'integer', 'min:0']);

    expect(DateField::make('opened_on')->required()->getRules())
        ->toBe(['required', 'date_format:Y-m-d']);

    expect(YesNoField::make('gst')->getRules())
        ->toBe(['nullable', 'in:0,1']);
});

it('lets an explicit pipe string carry presence unchanged', function () {
    expect(TextField::make('slug')->rules('required|alpha_dash')->getRules())
        ->toBe(['string', 'required', 'alpha_dash']);
});

it('turns required checkbox/toggle into accepted (always-posted contract)', function () {
    expect(CheckboxField::make('terms')->required()->getRules())->toBe(['accepted'])
        ->and(CheckboxField::make('featured')->getRules())->toBe(['in:0,1'])
        ->and(ToggleField::make('active')->getRules())->toBe(['in:0,1']);
});

it('emits in:options for pickers and member rules for arrays', function () {
    $select = SelectField::make('type')->options(['a' => 'A'])->required();
    expect((string) $select->getRules()[1])->toBe('in:"a"');

    $multi = MultiSelectField::make('tags')->options(['x' => 'X'])->max(3);
    $entries = $multi->ruleEntries();

    expect($entries)->toHaveKeys(['tags', 'tags.*'])
        ->and($entries['tags'])->toBe(['nullable', 'array', 'max:3'])
        ->and((string) $entries['tags.*'][0])->toBe('in:"x"');
});

it('aggregates form rules including panel fields', function () {
    $form = Form::make()->fields([
        TextField::make('name')->required(),
        TextField::make('manager')->opensPanel(
            Panel::make('contact')->fields([
                TextField::make('contact_email')->email(),
            ]),
        ),
    ]);

    $rules = $form->rules();

    expect($rules)->toHaveKeys(['name', 'manager', 'contact_email'])
        ->and($rules['name'])->toBe(['required', 'string'])
        ->and($rules['contact_email'])->toBe(['nullable', 'string', 'email']);
});

it('renders the client-side rule attributes', function () {
    expect(MoneyField::make('rate')->min(10)->max(99)->toHtml())
        ->toContain('data-lf-min="10"')
        ->toContain('data-lf-max="99"');

    expect(TextField::make('code')->minLength(2)->toHtml())
        ->toContain('minlength="2"');
});

it('renders the messages map on the form', function () {
    $this->app['session']->put('_token', 'test-token');

    expect(Form::make()->action('/x')->fields([TextField::make('a')])->toHtml())
        ->toContain('data-lf-messages=');
});
