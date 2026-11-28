<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Console;

use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Console\Command;

/**
 * Artisan CLI diagnostic command to verify Fanzly connection and active WhatsApp number.
 */
class TestFanzlyCommand extends Command
{
    protected $signature = 'fanzly:test {phone? : Optional WhatsApp number to send a live verification test}';

    protected $description = 'Verify Fanzly API connection and optionally test sending via your active WhatsApp sender';

    public function handle(FanzlyManager $fanzly): int
    {
        $this->info('Checking connection to Fanzly platform...');
        $conn = $fanzly->verifyConnection();

        if (!$conn['authenticated']) {
            $this->error('Connection failed: ' . $conn['message']);

            return self::FAILURE;
        }

        $this->info("Connected & authenticated ({$conn['latency_ms']} ms).");

        $phone = $this->argument('phone');
        if (is_string($phone) && trim($phone) !== '') {
            $this->info("Testing active WhatsApp sender on {$phone}...");
            $wa = $fanzly->verifyWhatsAppNumber($phone);
            if ($wa['active']) {
                $this->info("WhatsApp number is ACTIVE! Message ID: {$wa['message_id']}, Status: {$wa['status']}");
            } else {
                $this->error("WhatsApp check failed: {$wa['message']}");

                return self::FAILURE;
            }
        } else {
            $this->line('Tip: Pass a phone number to also test your active WhatsApp sender: php artisan fanzly:test +201000000000');
        }

        return self::SUCCESS;
    }
}
