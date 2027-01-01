<?php

declare(strict_types=1);

namespace LaraForm;

use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LaraForm\Http\AssetController;
use LaraForm\Support\Assets;

/**
 * What: Boots the package — views, config, the internal asset route, the Blade directives,
 *       and the response auto-injection that delivers the JS/CSS to any page that rendered
 *       a LaraForm field.
 *
 * Why:  The install contract is `composer require` and nothing else: no publish step, no
 *       layout edits, no build tooling (the laragrid delivery model). Everything here is
 *       overridable — publish tags exist for config/views/assets, @laraformScripts/@laraformStyles
 *       take manual control, and config('laraform.inject_assets') turns injection off.
 *
 * When: Auto-discovered via composer extra.laravel.providers.
 */
class LaraFormServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/laraform.php', 'laraform');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'laraform');

        $this->registerAssetRoute();
        $this->registerBladeDirectives();
        $this->registerAssetInjection();
        $this->registerPublishing();
    }

    protected function registerAssetRoute(): void
    {
        if (config('laraform.asset_url') !== null) {
            return;
        }

        Route::get('/laraform/{file}', AssetController::class)
            ->where('file', '[a-z0-9\-\.]+')
            ->name('laraform.asset');
    }

    protected function registerBladeDirectives(): void
    {
        Blade::directive('laraformStyles', fn () => "<?php echo \LaraForm\Support\Assets::styleTag(); ?>");
        Blade::directive('laraformScripts', fn () => "<?php echo \LaraForm\Support\Assets::scriptTag(); ?>");
    }

    protected function registerAssetInjection(): void
    {
        Event::listen(RequestHandled::class, function (RequestHandled $event): void {
            if (Assets::shouldInject($event->response)) {
                Assets::inject($event->response);
            }
        });
    }

    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/laraform.php' => config_path('laraform.php'),
        ], 'laraform-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/laraform'),
        ], 'laraform-views');

        $this->publishes([
            __DIR__.'/../resources/js/laraform.js' => public_path('vendor/laraform/laraform.js'),
            __DIR__.'/../resources/js/laraform.min.js' => public_path('vendor/laraform/laraform.min.js'),
            __DIR__.'/../resources/css/laraform.css' => public_path('vendor/laraform/laraform.css'),
            __DIR__.'/../resources/css/laraform-headless.css' => public_path('vendor/laraform/laraform-headless.css'),
        ], 'laraform-assets');
    }
}
