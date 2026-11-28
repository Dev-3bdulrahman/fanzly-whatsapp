<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Console;

use Illuminate\Console\Command;

/**
 * Artisan helper to publish Fanzly config, migrations, and verify routes.
 */
class InstallFanzlyCommand extends Command
{
    protected $signature = 'fanzly:install {--migrate : Run database migrations immediately}';

    protected $description = 'Install the Fanzly WhatsApp & OTP package assets (config, migrations, translations)';

    public function handle(): int
    {
        $this->info('Publishing Fanzly configuration and migrations...');

        $this->call('vendor:publish', ['--tag' => 'fanzly-config', '--force' => false]);
        $this->call('vendor:publish', ['--tag' => 'fanzly-migrations', '--force' => false]);

        if ($this->option('migrate')) {
            $this->call('migrate');
        }

        $prefix = trim((string) config('fanzly.route_prefix', 'fanzly'), '/');
        $redirect = trim((string) config('fanzly.settings_redirect_route', 'fanzly-settings'), '/');

        $this->newLine();
        $this->info('Fanzly WhatsApp package installed successfully!');
        $this->line("  • Settings & Control Center UI : /{$prefix}");
        if ($redirect !== '' && $redirect !== $prefix) {
            $this->line("  • Redirect Route to Settings   : /{$redirect} -> /{$prefix}");
        }
        $this->line("  • Diagnostics CLI              : php artisan fanzly:test +201000000000");

        return self::SUCCESS;
    }
}
