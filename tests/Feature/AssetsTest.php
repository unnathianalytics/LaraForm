<?php

declare(strict_types=1);

use Illuminate\Http\Response;
use LaraForm\Support\Assets;

it('ships a minified bundle built from the current source', function () {
    $source = dirname(__DIR__, 2).'/resources/js/laraform.js';
    $minified = dirname(__DIR__, 2).'/resources/js/laraform.min.js';

    if (! is_file($minified)) {
        $this->fail('laraform.min.js is missing — run `npm run build`.');
    }

    // The banner records the hash of the source it was built from. If they diverge the
    // committed artifact is stale and would ship behaviour the source no longer has.
    $handle = fopen($minified, 'r');
    $banner = $handle === false ? '' : (string) fgets($handle);

    // LF-normalised to match the build script: git hands this file out CRLF on Windows
    // and LF elsewhere, and the artifact is identical either way.
    $normalized = str_replace("\r\n", "\n", (string) file_get_contents($source));
    $expected = substr(md5($normalized), 0, 12);

    if (! str_contains($banner, $expected)) {
        $this->fail("laraform.min.js is stale: built from a different laraform.js (expected src {$expected}) — run `npm run build`.");
    }

    expect($banner)->toContain($expected);
});

it('serves the minified bundle by default and the source when minify is off', function () {
    config()->set('laraform.minify', true);
    expect(Assets::scriptFile())->toBe('laraform.min.js');
    expect(Assets::scriptTag())->toContain('laraform.min.js')->toContain('defer');

    config()->set('laraform.minify', false);
    expect(Assets::scriptFile())->toBe('laraform.js');
    expect(Assets::scriptTag())->toContain('laraform.js')->not->toContain('min.js');
});

it('answers a conditional GET with 304', function () {
    $first = $this->get('/laraform/laraform.min.js');
    $first->assertOk();

    $etag = $first->headers->get('ETag');
    expect($etag)->not->toBeNull();
    expect($first->headers->get('Cache-Control'))->toContain('immutable');

    $this->withHeaders(['If-None-Match' => $etag])
        ->get('/laraform/laraform.min.js')
        ->assertStatus(304);
});

it('rejects files outside the servable whitelist', function () {
    $this->get('/laraform/secrets.js')->assertNotFound();
});

it('skips injection for non-HTML responses', function () {
    $json = new Response('{"data-lf":"</html>"}', 200, ['Content-Type' => 'application/json']);
    expect(Assets::shouldInject($json))->toBeFalse();

    $html = new Response('<html><head></head><body data-lf></body></html>', 200, ['Content-Type' => 'text/html']);
    expect(Assets::shouldInject($html))->toBeTrue();
});

it('injects the tags into head, and falls back to body', function () {
    $response = new Response(
        '<html><head><title>x</title></head><body data-lf></body></html>',
        200,
        ['Content-Type' => 'text/html']
    );
    Assets::inject($response);

    $content = (string) $response->getContent();
    expect($content)->toContain('laraform.min.js')
        ->toContain('rel="stylesheet"');
    // Tags land before </head>, not after it.
    expect(strpos($content, 'laraform.min.js'))->toBeLessThan((int) strpos($content, '</head>'));

    $headless = new Response(
        '<html><body data-lf></body></html>',
        200,
        ['Content-Type' => 'text/html']
    );
    Assets::inject($headless);
    $out = (string) $headless->getContent();
    expect(strpos($out, 'laraform.min.js'))->toBeLessThan((int) strpos($out, '</body>'));
});
