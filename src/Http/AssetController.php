<?php

declare(strict_types=1);

namespace LaraForm\Http;

use Illuminate\Http\Response;

/**
 * What: Serves the bundled JS/CSS over the internal /laraform/{file} route with immutable
 *       cache headers — the zero-publish asset path.
 *
 * Why:  `composer require` alone must produce a working install (no artisan publish, no npm).
 *       The URL carries a content-hash ?v=, so far-future immutable caching is safe. Only a
 *       fixed whitelist of files is servable — no path traversal surface.
 *
 * When: Bound by the service provider when config('laraform.asset_url') is null (the default).
 */
class AssetController
{
    /** @var array<string, string> servable file => mime type */
    private const FILES = [
        'laraform.js' => 'application/javascript; charset=utf-8',
        'laraform.css' => 'text/css; charset=utf-8',
        'laraform-headless.css' => 'text/css; charset=utf-8',
    ];

    public function __invoke(string $file): Response
    {
        abort_unless(isset(self::FILES[$file]), 404);

        $dir = str_ends_with($file, '.js') ? 'js' : 'css';
        $path = dirname(__DIR__, 2).'/resources/'.$dir.'/'.$file;

        abort_unless(is_file($path), 404);

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => self::FILES[$file],
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
