<?php

declare(strict_types=1);

use LaraForm\Fields\CheckboxField;
use LaraForm\Fields\CheckboxGroupField;
use LaraForm\Fields\DateField;
use LaraForm\Fields\IntegerField;
use LaraForm\Fields\MoneyField;
use LaraForm\Fields\MultiSelectField;
use LaraForm\Fields\RadioField;
use LaraForm\Fields\SearchSelectField;
use LaraForm\Fields\SelectField;
use LaraForm\Fields\TextareaField;
use LaraForm\Fields\TextField;
use LaraForm\Fields\ToggleField;
use LaraForm\Form;

it('renders a text field with the shared surface', function () {
    $html = TextField::make('party')->label('Party name')->upper()->required()->help('Legal name')->toHtml();

    expect($html)
        ->toContain('data-lf="text"')
        ->toContain('data-lf-transform="upper"')
        ->toContain('name="party"')
        ->toContain('id="lf-party"')
        ->toContain('Party name')
        ->toContain('lf-required')
        ->toContain('aria-describedby="lf-party-help"')
        ->toContain('Legal name');
});

it('renders the date field as visible box + hidden canonical input', function () {
    $html = DateField::make('invoice_date')->label('Invoice date')->financialYear(4, 2026)->default('2026-12-31')->toHtml();

    expect($html)
        ->toContain('data-lf="date"')
        ->toContain('data-lf-display="d-m-Y"')
        ->toContain('data-lf-value-format="Y-m-d"')
        ->toContain('data-lf-fy-month="4"')
        ->toContain('data-lf-fy-year="2026"')
        ->toContain('type="hidden" name="invoice_date" value="2026-12-31"')
        ->toContain('value="31-12-2026"')
        ->toContain('inputmode="numeric"');
});

it('renders the number field with scale, grouping and prefix', function () {
    $html = MoneyField::make('amount')->label('Amount')->indian()->prefix('₹')->default(1234567.5)->toHtml();

    expect($html)
        ->toContain('data-lf="number"')
        ->toContain('data-lf-scale="2"')
        ->toContain('data-lf-grouping="indian"')
        ->toContain('type="hidden" name="amount" value="1234567.50"')
        ->toContain('value="12,34,567.50"')
        ->toContain('lf-number-prefix');

    expect(IntegerField::make('qty')->toHtml())->toContain('data-lf-scale="0"');
});

it('renders a native select with options and placeholder', function () {
    $html = SelectField::make('uom')->label('Unit')->placeholder('Pick…')->options(['kg' => 'Kilograms'])->default('kg')->toHtml();

    expect($html)
        ->toContain('data-lf="select"')
        ->toContain('<option value="">Pick…</option>')
        ->toContain('<option value="kg" selected')
        ->toContain('Kilograms');
});

it('renders the combobox with embedded options JSON and hidden value', function () {
    $html = SearchSelectField::make('customer_id')->label('Customer')->options([1 => 'Aarav'])->default(1)->toHtml();

    expect($html)
        ->toContain('data-lf="search-select"')
        ->toContain('role="combobox"')
        ->toContain('data-lf-options')
        ->toContain('type="hidden" name="customer_id" value="1"')
        ->toContain('value="Aarav"')
        ->toContain('role="listbox"');
});

it('renders the combobox in remote mode', function () {
    $html = SearchSelectField::make('customer_id')->optionsUrl('/api/customers')->minChars(2)->toHtml();

    expect($html)
        ->toContain('data-lf-url="/api/customers"')
        ->toContain('data-lf-min-chars="2"')
        ->not->toContain('data-lf-options');
});

it('renders the multi select as a native multiple with selections', function () {
    $html = MultiSelectField::make('tags')->options(['a' => 'A', 'b' => 'B'])->default(['b'])->max(3)->toHtml();

    expect($html)
        ->toContain('data-lf="multi-select"')
        ->toContain('data-lf-max="3"')
        ->toContain('name="tags[]"')
        ->toContain('multiple')
        ->toContain('<option value="b" selected');
});

it('renders checkbox and toggle with the always-posted pair', function () {
    $checkbox = CheckboxField::make('active')->label('Active')->default(true)->toHtml();
    $toggle = ToggleField::make('dark')->label('Dark')->toHtml();

    expect($checkbox)
        ->toContain('type="hidden" name="active" value="0"')
        ->toContain('type="checkbox"')
        ->toContain('checked');

    expect($toggle)
        ->toContain('role="switch"')
        ->toContain('data-lf="toggle"')
        ->not->toContain(' checked');
});

it('renders radio and checkbox groups as fieldsets with one group stop', function () {
    $radio = RadioField::make('payment')->label('Mode')->options(['cash' => 'Cash', 'upi' => 'UPI'])->default('upi')->inline()->toHtml();
    $group = CheckboxGroupField::make('days')->label('Days')->options(['mon' => 'Mon'])->toHtml();

    expect($radio)
        ->toContain('<fieldset')
        ->toContain('data-lf="group"')
        ->toContain('lf-group--inline');

    // `checked` must land on the DEFAULTED option and no other. Asserted per input
    // element rather than as one literal string: the attributes are emitted across
    // separate lines with `class` between `value` and `checked`, so adjacency proves
    // nothing either way.
    $inputs = [];
    foreach (explode('<input', $radio) as $chunk) {
        if (preg_match('/value="([^"]+)"/', $chunk, $m)) {
            $inputs[$m[1]] = str_contains(explode('>', $chunk)[0], 'checked');
        }
    }

    expect($inputs)->toBe(['cash' => false, 'upi' => true]);

    expect($group)
        ->toContain('name="days[]"')
        ->toContain('<legend');
});

it('renders the yesno field as one-char box + hidden 1/0 input', function () {
    $html = \LaraForm\Fields\YesNoField::make('taxable')->label('Taxable?')->default('y')->toHtml();

    expect($html)
        ->toContain('data-lf="yesno"')
        ->toContain('type="hidden" name="taxable" value="1"')
        ->toContain('maxlength="1"')
        ->toContain('value="Y"')
        ->toContain('placeholder="Y/N"');
});

it('renders the opensPanel handoff attribute on the control', function () {
    $html = TextField::make('item')->opensPanel('item-desc')->toHtml();

    expect($html)->toContain('data-lf-panel="item-desc"');
});

it('renders textarea with rows', function () {
    expect(TextareaField::make('notes')->rows(5)->toHtml())
        ->toContain('rows="5"')
        ->toContain('data-lf="textarea"');
});

it('renders the form with csrf, spoofing and the enter-advance contract', function () {
    $this->app['session']->put('_token', 'test-token');

    $html = Form::make()
        ->action('/invoices/1')
        ->method('PUT')
        ->fields([TextField::make('party')])
        ->submit('Update')
        ->enterOnLast('stay')
        ->toHtml();

    expect($html)
        ->toContain('data-lf-form')
        ->toContain('data-lf-enter="1"')
        ->toContain('data-lf-enter-last="stay"')
        ->toContain('method="POST"')
        ->toContain('name="_method" value="PUT"')
        ->toContain('name="_token"')
        ->toContain('novalidate')
        ->toContain('name="party"')
        ->toContain('>Update</button>');
});

it('derives ids and state keys from bracket names', function () {
    $field = TextField::make('user[email]');

    expect($field->htmlId())->toBe('lf-user-email')
        ->and($field->stateKey())->toBe('user.email');
});
