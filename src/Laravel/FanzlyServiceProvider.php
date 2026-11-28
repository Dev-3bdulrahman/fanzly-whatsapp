<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel;

use Fanzly\WhatsApp\Contracts\HttpTransportInterface;
use Fanzly\WhatsApp\Http\CurlTransport;
use Fanzly\WhatsApp\Laravel\Console\InstallFanzlyCommand;
use Fanzly\WhatsApp\Laravel\Console\TestFanzlyCommand;
use Fanzly\WhatsApp\Laravel\Repositories\CampaignRepository;
use Fanzly\WhatsApp\Laravel\Repositories\LogRepository;
use Fanzly\WhatsApp\Laravel\Repositories\SettingsRepository;
use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Fanzly\WhatsApp\Shortcodes\ShortcodeRenderer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel auto-discovered ServiceProvider for the Fanzly WhatsApp & OTP package.
 */
class FanzlyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/fanzly.php', 'fanzly');

        $this->app->singleton(HttpTransportInterface::class, static function (): HttpTransportInterface {
            return new CurlTransport(
                timeoutSeconds: (int) config('fanzly.timeout', 30),
                verifySsl: (bool) config('fanzly.verify_ssl', true),
            );
        });

        $this->app->singleton(SettingsRepository::class, static function (): SettingsRepository {
            return new SettingsRepository(
                fallbackPath: (string) config('fanzly.fallback_storage_path', storage_path('app/fanzly-settings.json')),
            );
        });

        $this->app->singleton(LogRepository::class, static fn (): LogRepository => new LogRepository());
        $this->app->singleton(CampaignRepository::class, static fn (): CampaignRepository => new CampaignRepository());
        $this->app->singleton(ShortcodeRenderer::class, static fn (): ShortcodeRenderer => new ShortcodeRenderer());

        $this->app->singleton(FanzlyManager::class, function ($app): FanzlyManager {
            return new FanzlyManager(
                settings: $app->make(SettingsRepository::class),
                logs: $app->make(LogRepository::class),
                campaigns: $app->make(CampaignRepository::class),
                shortcodes: $app->make(ShortcodeRenderer::class),
                transport: $app->make(HttpTransportInterface::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../../resources/lang', 'fanzly');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'fanzly');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        $this->registerRoutes();
        $this->registerBladeDirectives();
        $this->registerPublishing();

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallFanzlyCommand::class,
                TestFanzlyCommand::class,
            ]);
        }
    }

    private function registerRoutes(): void
    {
        $prefix = trim((string) config('fanzly.route_prefix', 'fanzly'), '/');
        $middleware = (array) config('fanzly.route_middleware', ['web', 'auth']);
        $widgetMiddleware = (array) config('fanzly.widget_middleware', ['web', 'throttle:10,1']);

        Route::group([
            'prefix' => $prefix,
            'middleware' => $middleware,
        ], function (): void {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
        });

        Route::group([
            'prefix' => $prefix,
            'middleware' => $widgetMiddleware,
        ], function (): void {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/widget.php');
        });

        $redirectPath = trim((string) config('fanzly.settings_redirect_route', 'fanzly-settings'), '/');
        if ($redirectPath !== '' && $redirectPath !== $prefix) {
            Route::middleware($middleware)
                ->get($redirectPath, static fn () => redirect()->route('fanzly.dashboard'))
                ->name('fanzly.settings.redirect');
        }
    }

    private function registerBladeDirectives(): void
    {
        Blade::directive('fanzlyRegisterOtp', static function (string $expression = ''): string {
            $expr = trim($expression) !== '' ? $expression : '[]';

            return "<?php echo app(\\Fanzly\\WhatsApp\\Laravel\\Services\\FanzlyManager::class)->renderShortcode('fanzly_register_otp', {$expr}); ?>";
        });

        Blade::directive('fanzlyLoginOtp', static function (string $expression = ''): string {
            $expr = trim($expression) !== '' ? $expression : '[]';

            return "<?php echo app(\\Fanzly\\WhatsApp\\Laravel\\Services\\FanzlyManager::class)->renderShortcode('fanzly_login_otp', {$expr}); ?>";
        });

        Blade::directive('fanzlyResetOtp', static function (string $expression = ''): string {
            $expr = trim($expression) !== '' ? $expression : '[]';

            return "<?php echo app(\\Fanzly\\WhatsApp\\Laravel\\Services\\FanzlyManager::class)->renderShortcode('fanzly_reset_otp', {$expr}); ?>";
        });

        Blade::directive('fanzlyShortcode', static function (string $expression): string {
            return "<?php echo app(\\Fanzly\\WhatsApp\\Laravel\\Services\\FanzlyManager::class)->parseShortcodes({$expression}); ?>";
        });
    }

    private function registerPublishing(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/fanzly.php' => config_path('fanzly.php'),
        ], 'fanzly-config');

        $this->publishes([
            __DIR__ . '/../../database/migrations/' => database_path('migrations'),
        ], 'fanzly-migrations');

        $this->publishes([
            __DIR__ . '/../../resources/views' => resource_path('views/vendor/fanzly'),
        ], 'fanzly-views');

        $this->publishes([
            __DIR__ . '/../../resources/lang' => lang_path('vendor/fanzly'),
        ], 'fanzly-lang');
    }
}

