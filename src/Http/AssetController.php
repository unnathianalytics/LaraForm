<?php

declare(strict_types=1);

namespace LaraForm\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LaraForm\Support\Assets;

/**
 * What: Serves the bundled JS/CSS over the internal /laraform/{file} route with immutable
 *       cache headers and conditional-GET support — the zero-publish asset path.
 *
 * Why:  `composer require` alone must produce a working install (no artisan publish, no npm).
 *       The URL carries a content-hash ?v=, so far-future immutable caching is safe. Only a
 *       fixed whitelist of files is servable — no path traversal surface. The ETag covers
 *       the cases immutable caching does not: a shift-reload, a proxy revalidating, or a
 *       client that dropped the entry — those answer 304 instead of re-sending the bundle.
 *
 * When: Bound by the service provider when config('laraform.asset_url') is null (the default).
 */
class AssetController
{
    /** @var array<string, string> servable file => mime type */
    private const FILES = [
        'laraform.js' => 'application/javascript; charset=utf-8',
        'laraform.min.js' => 'application/javascript; charset=utf-8',
        'laraform.css' => 'text/css; charset=utf-8',
        'laraform-headless.css' => 'text/css; charset=utf-8',
    ];

    public function __invoke(Request $request, string $file): Response
    {
        abort_unless(isset(self::FILES[$file]), 404);

        $path = Assets::path($file);

        abort_unless(is_file($path), 404);

        $etag = '"'.substr((string) md5_file($path), 0, 16).'"';

        $headers = [
            'Content-Type' => self::FILES[$file],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => $etag,
        ];

        // Conditional GET: the client already holds this exact bytes.
        if (trim((string) $request->headers->get('If-None-Match')) === $etag) {
            return response('', 304, $headers);
        }

        return response((string) file_get_contents($path), 200, $headers);
    }
}
