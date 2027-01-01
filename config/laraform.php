<?php

declare(strict_types=1);

/**
 * LaraForm — application-wide defaults.
 *
 * Every value here is a DEFAULT only: any form or field overrides any of them through its
 * chained definition (->enterAdvance(), DateField::displayFormat(), ->financialYear(),
 * MoneyField::decimals(), ...). Per the package's design rule, behavior is controlled in
 * the field definition — this file exists solely so an app can shift the baseline once
 * instead of chaining the same override onto every field.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Theme
    |--------------------------------------------------------------------------
    | 'default'  — the shipped stylesheet, driven entirely by CSS custom
    |              properties (override --lf-* tokens to restyle; Tailwind
    |              apps can feed theme() values into the tokens).
    | 'headless' — structural CSS only (popups, focus management, sr-only);
    |              bring your own utility classes via 'classes' below.
    */
    'theme' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Class hooks
    |--------------------------------------------------------------------------
    | Extra classes appended to each rendered part. Works with both themes;
    | this is the Tailwind seam when theme = 'headless'.
    */
    'classes' => [
        'form' => '',
        'field' => '',      // outer wrapper
        'label' => '',
        'control' => '',    // input / textarea / select / trigger button
        'help' => '',
        'error' => '',
        'popup' => '',      // listbox panels
        'option' => '',
        'chip' => '',       // multi-select tags
        'panel' => '',      // panel <dialog> hosts
    ],

    /*
    |--------------------------------------------------------------------------
    | Keyboard flow
    |--------------------------------------------------------------------------
    | enter_advance — Enter commits the field and moves focus to the next one
    |                 (Shift+Enter moves back; Ctrl+Enter inside a textarea).
    |                 The data-entry serpentine flow, same spirit as
    |                 laragrid's 'entry' keymap.
    | enter_on_last — what Enter does on the LAST field: 'submit' | 'stay'.
    */
    'enter_advance' => true,
    'enter_on_last' => 'submit',

    /*
    |--------------------------------------------------------------------------
    | Client-side messages
    |--------------------------------------------------------------------------
    | Shown when a forward Enter is refused: an empty ->required() field, a
    | number outside ->min()/->max(), text shorter than ->minLength(), or a
    | malformed email. :min/:max placeholders are substituted. Everything
    | else — and everything again — is validated server-side via
    | Form::rules()/validate().
    */
    'messages' => [
        'required' => 'This field is required',
        'min' => 'Must be at least :min',
        'max' => 'Must be at most :max',
        'between' => 'Must be between :min and :max',
        'min_length' => 'Must be at least :min characters',
        'email' => 'Enter a valid email address',
    ],

    /*
    |--------------------------------------------------------------------------
    | Dates
    |--------------------------------------------------------------------------
    | display        — default display pattern typed text snaps to after a
    |                  successful resolve (PHP date() tokens: d, m, Y, M). The
    |                  TOKEN ORDER also drives typed-input parsing: 'd-m-Y'
    |                  reads `3112` as dd-mm, 'm/d/Y' reads `1231` as mm-dd,
    |                  'Y-m-d' reads `20261231`. Month-name (M) patterns
    |                  display-only fall back to day-first parsing.
    | value          — the canonical value posted via the hidden input.
    | fy_start_month — financial-year start month (1-12) used by fuzzy date
    |                  entry to infer a missing year (`31/12` → inside the
    |                  current FY window), or null to disable FY inference
    |                  (plain calendar-year parsing). Opt back in per field
    |                  via ->financialYear().
    */
    'date' => [
        'display' => 'd-m-Y',
        'value' => 'Y-m-d',
        'fy_start_month' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Numbers
    |--------------------------------------------------------------------------
    | decimals — default scale for MoneyField (IntegerField is always 0).
    | grouping — 'plain' (1,234,567) or 'indian' (12,34,567) thousands
    |            grouping applied to the resolved display text.
    */
    'number' => [
        'decimals' => 2,
        'grouping' => 'plain',
    ],

    /*
    |--------------------------------------------------------------------------
    | Search select
    |--------------------------------------------------------------------------
    | debounce   — ms delay before a remote optionsUrl() fetch fires.
    | min_chars  — minimum typed characters before remote fetching starts.
    | no_results — the empty-state text shown in the popup.
    */
    'search_select' => [
        'debounce' => 250,
        'min_chars' => 0,
        'no_results' => 'No results found',
    ],

    /*
    |--------------------------------------------------------------------------
    | Panels
    |--------------------------------------------------------------------------
    | Defaults for package-rendered panels (Field::opensPanel(Panel::make(...))).
    | done — the Done button label; hint — the footer hint ('' hides it).
    */
    'panel' => [
        'done' => 'Done',
        'hint' => 'Enter to move down · Esc to close',
    ],

    /*
    |--------------------------------------------------------------------------
    | Asset injection
    |--------------------------------------------------------------------------
    | When true the service provider auto-injects the script and stylesheet
    | into responses that rendered a LaraForm field (the laragrid model).
    | Set false to take manual control via @laraformScripts / @laraformStyles.
    */
    'inject_assets' => true,

    /*
    |--------------------------------------------------------------------------
    | Minified bundle
    |--------------------------------------------------------------------------
    | Serve the minified laraform.min.js (roughly a third the size of the
    | readable source). Set false to serve the unminified laraform.js instead,
    | which is what you want when debugging the engine itself.
    */
    'minify' => true,

    /*
    |--------------------------------------------------------------------------
    | Asset URL
    |--------------------------------------------------------------------------
    | null serves the bundled files over the internal /laraform/{file} route.
    | Set a base URL to serve them from a CDN or a published copy
    | (e.g. '/vendor/laraform' after `artisan vendor:publish --tag=laraform-assets`).
    */
    'asset_url' => null,

];
