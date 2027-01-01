<?php

declare(strict_types=1);

use Illuminate\Support\HtmlString;
use LaraForm\Fields\TextField;
use LaraForm\Form;
use LaraForm\Panel;

it('renders the panel dialog with title, hint, done and width', function () {
    $html = Panel::make('item-desc')
        ->title('Item description')
        ->fields([TextField::make('desc1')->label('Description 1')])
        ->doneLabel('OK')
        ->hint('Custom hint')
        ->width('40rem')
        ->toHtml();

    expect($html)
        ->toContain('<dialog')
        ->toContain('data-lf="panel"')
        ->toContain('data-lf-panel-host="item-desc"')
        ->toContain('--lf-panel-width: 40rem')
        ->toContain('aria-labelledby="lf-panel-item-desc-title"')
        ->toContain('Item description')
        ->toContain('name="desc1"')
        ->toContain('data-lf-panel-close')
        ->toContain('data-lf-panel-done')
        ->toContain('>OK</button>')
        ->toContain('Custom hint');
});

it('falls back to config defaults for done and hint', function () {
    $html = Panel::make('p')->toHtml();

    expect($html)
        ->toContain('>Done</button>')
        ->toContain('Enter to move down · Esc to close');
});

it('hides the hint when set to an empty string', function () {
    expect(Panel::make('p')->hint('')->toHtml())->not->toContain('lf-panel-hint');
});

it('renders slots in declaration order, escaping plain strings', function () {
    $html = Panel::make('p')
        ->slot(TextField::make('a'))
        ->slot(new HtmlString('<hr class="raw-slot">'))
        ->slot('<b>escaped</b>')
        ->toHtml();

    expect($html)
        ->toContain('name="a"')
        ->toContain('<hr class="raw-slot">')
        ->toContain('&lt;b&gt;escaped&lt;/b&gt;')
        ->not->toContain('<b>escaped</b>');

    expect(strpos($html, 'name="a"'))
        ->toBeLessThan(strpos($html, 'raw-slot'))
        ->and(strpos($html, 'raw-slot'))->toBeLessThan(strpos($html, 'escaped'));
});

it('resolves view slots lazily at render time', function () {
    // The package's own meta partial doubles as an arbitrary-view fixture.
    $panel = Panel::make('p')->view('laraform::fields.partials.meta', [
        'field' => TextField::make('x')->help('View slot works'),
        'error' => null,
    ]);

    expect($panel->toHtml())->toContain('View slot works');
});

it('refuses livewire slots without livewire installed', function () {
    Panel::make('p')->livewire('item-grid')->toHtml();
})->throws(RuntimeException::class, 'livewire/livewire');

it('attaches to a field: data-lf-panel attribute + Form renders the dialog once', function () {
    $panel = Panel::make('item-desc')->title('Item description')
        ->fields([TextField::make('desc1')]);

    $this->app['session']->put('_token', 'test-token');

    $html = Form::make()->action('/save')->fields([
        TextField::make('item')->opensPanel($panel),
        TextField::make('other')->opensPanel($panel), // same panel twice → dedupe
    ])->toHtml();

    expect($html)
        ->toContain('data-lf-panel="item-desc"')
        ->toContain('data-lf-panel-host="item-desc"');

    expect(substr_count($html, 'data-lf-panel-host="item-desc"'))->toBe(1);
});

it('keeps string mode host-owned: attribute yes, dialog no', function () {
    $this->app['session']->put('_token', 'test-token');

    $html = Form::make()->action('/save')->fields([
        TextField::make('item')->opensPanel('item-desc'),
    ])->toHtml();

    expect($html)
        ->toContain('data-lf-panel="item-desc"')
        ->not->toContain('data-lf-panel-host');
});

it('exposes panel name and object from either declaration shape', function () {
    $panel = Panel::make('x');

    expect(TextField::make('a')->opensPanel($panel)->getOpensPanel())->toBe('x')
        ->and(TextField::make('a')->opensPanel($panel)->getPanel())->toBe($panel)
        ->and(TextField::make('a')->opensPanel('y')->getOpensPanel())->toBe('y')
        ->and(TextField::make('a')->opensPanel('y')->getPanel())->toBeNull();
});

it('resolves slots per render, never caching them across renders', function () {
    // Slots are resolved ahead of the view so a ->livewire() failure surfaces as itself
    // rather than a ViewException. That memo is render-scoped on purpose: resolved slots
    // embed request state (old() input, $errors) and must not outlive their render.
    $panel = Panel::make('p')->fields([TextField::make('a')->label('A')]);

    expect($panel->toHtml())->toBe($panel->toHtml())->toContain('name="a"');

    // Content added after a render still shows up.
    $panel->slot(TextField::make('b')->label('B'));
    expect($panel->toHtml())->toContain('name="a"')->toContain('name="b"');

    expect((new ReflectionProperty(Panel::class, 'resolvedSlots'))->getValue($panel))->toBeNull();
});
