<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Jobs;

use Fanzly\WhatsApp\Exceptions\FanzlyException;
use Fanzly\WhatsApp\Laravel\Repositories\CampaignRepository;
use Fanzly\WhatsApp\Laravel\Repositories\LogRepository;
use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued job to dispatch a single campaign message cleanly without blocking HTTP requests.
 */
class SendCampaignMessageJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public function __construct(
        public readonly int $campaignId,
        public readonly string $phone,
        public readonly string $name,
        public readonly string $message,
    ) {
        $queue = (string) config('fanzly.campaigns.queue_name', 'default');
        if ($queue !== '' && $queue !== 'default') {
            $this->onQueue($queue);
        }
    }

    public function handle(
        FanzlyManager $manager,
        CampaignRepository $campaigns,
        LogRepository $logs,
    ): void {
        try {
            $response = $manager->client()->sendWhatsApp($this->phone, $this->message);
            $result = [
                'phone' => $this->phone,
                'name' => $this->name,
                'success' => true,
                'message_id' => $response['message_id'] ?? null,
                'status' => $response['status_text'] ?? $response['status'] ?? 'queued',
                'error' => null,
            ];

            $logs->record(
                type: 'campaign',
                phone: $this->phone,
                messageId: $response['message_id'] ?? null,
                senderType: 'custom',
                status: (string) $result['status'],
                latencyMs: (int) ($response['latency_ms'] ?? 0),
                requestPayload: ['campaign_id' => $this->campaignId, 'phone' => $this->phone],
                responsePayload: $response,
            );
        } catch (FanzlyException $e) {
            $result = [
                'phone' => $this->phone,
                'name' => $this->name,
                'success' => false,
                'message_id' => null,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];

            $logs->record(
                type: 'campaign',
                phone: $this->phone,
                messageId: null,
                senderType: 'custom',
                status: 'failed',
                requestPayload: ['campaign_id' => $this->campaignId, 'phone' => $this->phone],
                responsePayload: $e->getResponseData(),
                errorMessage: $e->getMessage(),
            );
        }

        $campaigns->appendRecipientResult($this->campaignId, $result);
    }
}

