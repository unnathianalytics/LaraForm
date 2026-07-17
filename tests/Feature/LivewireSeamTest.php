<?php

declare(strict_types=1);

use LaraForm\Fields\SearchSelectField;

it('renders the search adapter attribute in adapter mode', function () {
    $html = SearchSelectField::make('account_id')->searchVia('accounts')->minChars(1)->toHtml();

    expect($html)
        ->toContain('data-lf-search="accounts"')
        ->not->toContain('data-lf-url');
});

it('keeps url mode independent of adapter mode', function () {
    $html = SearchSelectField::make('account_id')->optionsUrl('/api/accounts')->toHtml();

    expect($html)
        ->toContain('data-lf-url="/api/accounts"')
        ->not->toContain('data-lf-search');
});
