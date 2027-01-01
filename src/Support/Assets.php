<?php

declare(strict_types=1);

namespace LaraForm\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * What: Builds the LaraForm asset tags (script/style, content-hash versioned) and performs
 *       the response auto-injection — the zero-blade-config delivery path.
 *
 * Why:  A page that renders a LaraForm field must receive laraform.{js,css} without the
 *       developer registering anything in a layout. The injection trigger is the rendered
 *       HTML itself (`data-lf` in the response — stateless, so Octane/queue workers need
 *       no per-request flag hygiene), it skips responses that already carry the assets
 *       (manual @laraformScripts/@laraformStyles present), and it can be disabled wholesale
 *       via config('laraform.inject_assets'). config('laraform.asset_url') redirects the
 *       tags at a CDN/published copy instead of the internal route. Mirrors laragrid's
 *       Assets support class so both packages deliver identically.
 *
 * When: inject() runs on Laravel's RequestHandled event (registered by the service
 *       provider); the tag builders also back the Blade directives.
 */
class Assets
{
    /** Cached content-hash version (per process) — busts browser caches on package upgrade. */
    private static ?string $version = null;

    public static function scriptTag(): string
    {
        return '<script src="'.self::url(self::scriptFile()).'" defer></script>';
    }

    /**
     * The JS filename to serve: the minified build by default, the readable source when
     * config('laraform.minify') is off or the built artifact is missing (a source
     * checkout that has not run `npm run build`).
     */
    public static function scriptFile(): string
    {
        if (config('laraform.minify', true) === false) {
            return 'laraform.js';
        }

        return is_file(self::path('laraform.min.js')) ? 'laraform.min.js' : 'laraform.js';
    }

    /** The absolute path of a bundled asset file. */
    public static function path(string $file): string
    {
        $dir = str_ends_with($file, '.js') ? 'js' : 'css';

        return dirname(__DIR__, 2).'/resources/'.$dir.'/'.$file;
    }

    public static function styleTag(): string
    {
        $file = config('laraform.theme') === 'headless' ? 'laraform-headless.css' : 'laraform.css';

        return '<link rel="stylesheet" href="'.self::url($file).'">';
    }

    /**
     * The URL for one asset file: the configured asset_url base when set (CDN / published
     * copy), else the internal serving route — both with the ?v= content hash.
     */
    public static function url(string $file): string
    {
        $base = config('laraform.asset_url');
        $path = is_string($base) && $base !== ''
            ? rtrim($base, '/').'/'.$file
            : route('laraform.asset', ['file' => $file], false);

        return $path.'?v='.self::version();
    }

    /**
     * A short content hash of the bundled JS — one version stamps both tags (the CSS ships
     * in the same release, so a JS change is the upgrade signal).
     */
    public static function version(): string
    {
        if (self::$version !== null) {
            return self::$version;
        }

        $path = self::path('laraform.js');
        $hash = is_file($path) ? md5_file($path) : false;

        return self::$version = $hash === false ? 'dev' : substr($hash, 0, 12);
    }

    /**
     * Whether this response should receive the tags: an HTML page that rendered at least
     * one LaraForm field and doesn't already reference the bundle.
     */
    public static function shouldInject(Response $response): bool
    {
        if (! config('laraform.inject_assets', true)) {
            return false;
        }

        // Cheap gate first: this listener sees EVERY response, and scanning the body of a
        // JSON payload or a file download for markers is pure waste.
        $type = $response->headers->get('Content-Type', '');
        if ($type !== '' && ! str_contains($type, 'text/html')) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content)
            && str_contains($content, 'data-lf')
            && str_contains($content, '</html>')
            && ! str_contains($content, 'laraform.js');
    }

    /**
     * Inject the style into <head> and the deferred script alongside it. Falls back to
     * before </body> for head-less documents.
     */
    public static function inject(Response $response): void
    {
        $content = $response->getContent();
        if (! is_string($content)) {
            return;
        }

        $tags = self::styleTag().self::scriptTag();

        // stripos + substr_replace rather than preg_replace: no pattern compilation and no
        // regex pass over the whole document, on a path that runs for every HTML response.
        $at = stripos($content, '</head>');
        if ($at === false) {
            $at = stripos($content, '</body>');
        }

        if ($at !== false) {
            $response->setContent(substr_replace($content, $tags, $at, 0));
            // The length changed; a stale Content-Length would truncate the page.
            $response->headers->remove('Content-Length');
        }
    }
}
