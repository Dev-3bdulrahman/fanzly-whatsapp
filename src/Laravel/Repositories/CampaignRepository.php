<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Persists WhatsApp broadcast campaigns and per-recipient results.
 */
class CampaignRepository
{
    private ?bool $tableExists = null;

    /**
     * @param  array<int, array<string, string>>  $recipients
     */
    public function create(
        string $name,
        string $senderType,
        string $messageTemplate,
        array $recipients,
        int $delayMs,
        string $status = 'running',
    ): int {
        if (!$this->hasTable()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        return (int) DB::table('fanzly_campaigns')->insertGetId([
            'name' => $name,
            'sender_type' => $senderType,
            'message_template' => $messageTemplate,
            'total_recipients' => count($recipients),
            'sent_count' => 0,
            'failed_count' => 0,
            'status' => $status,
            'delay_ms' => $delayMs,
            'recipients_payload' => json_encode($recipients, JSON_UNESCAPED_UNICODE),
            'results_payload' => json_encode([], JSON_UNESCAPED_UNICODE),
            'started_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     */
    public function complete(int $campaignId, int $sentCount, int $failedCount, array $results, string $status = 'completed'): void
    {
        if ($campaignId <= 0 || !$this->hasTable()) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        DB::table('fanzly_campaigns')->where('id', $campaignId)->update([
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'status' => $status,
            'results_payload' => json_encode($results, JSON_UNESCAPED_UNICODE),
            'completed_at' => $status === 'completed' ? $now : null,
            'updated_at' => $now,
        ]);
    }

    /**
     * @param  array<string, mixed>  $itemResult
     */
    public function appendRecipientResult(int $campaignId, array $itemResult): void
    {
        if ($campaignId <= 0 || !$this->hasTable()) {
            return;
        }

        $row = DB::table('fanzly_campaigns')->where('id', $campaignId)->first();
        if (!$row) {
            return;
        }

        $results = json_decode((string) ($row->results_payload ?? '[]'), true);
        if (!is_array($results)) {
            $results = [];
        }
        $results[] = $itemResult;

        $sentCount = (int) $row->sent_count + (!empty($itemResult['success']) ? 1 : 0);
        $failedCount = (int) $row->failed_count + (empty($itemResult['success']) ? 1 : 0);
        $done = ($sentCount + $failedCount) >= (int) $row->total_recipients;
        $now = date('Y-m-d H:i:s');

        DB::table('fanzly_campaigns')->where('id', $campaignId)->update([
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'status' => $done ? 'completed' : 'queued',
            'results_payload' => json_encode($results, JSON_UNESCAPED_UNICODE),
            'completed_at' => $done ? $now : null,
            'updated_at' => $now,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 15): array
    {
        if (!$this->hasTable()) {
            return [];
        }

        try {
            $rows = DB::table('fanzly_campaigns')->orderByDesc('id')->limit($limit)->get();

            return array_map(static function (object $row): array {
                $results = json_decode((string) ($row->results_payload ?? '[]'), true);

                return [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'sender_type' => (string) $row->sender_type,
                    'message_template' => (string) $row->message_template,
                    'total_recipients' => (int) $row->total_recipients,
                    'sent_count' => (int) $row->sent_count,
                    'failed_count' => (int) $row->failed_count,
                    'status' => (string) $row->status,
                    'results' => is_array($results) ? $results : [],
                    'created_at' => (string) $row->created_at,
                    'completed_at' => $row->completed_at,
                ];
            }, $rows->all());
        } catch (Throwable) {
            return [];
        }
    }

    public function find(int $campaignId): ?array
    {
        if (!$this->hasTable()) {
            return null;
        }

        $row = DB::table('fanzly_campaigns')->where('id', $campaignId)->first();
        if (!$row) {
            return null;
        }

        $results = json_decode((string) ($row->results_payload ?? '[]'), true);

        return [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'sender_type' => (string) $row->sender_type,
            'message_template' => (string) $row->message_template,
            'total_recipients' => (int) $row->total_recipients,
            'sent_count' => (int) $row->sent_count,
            'failed_count' => (int) $row->failed_count,
            'status' => (string) $row->status,
            'results' => is_array($results) ? $results : [],
            'created_at' => (string) $row->created_at,
            'completed_at' => $row->completed_at,
        ];
    }

    private function hasTable(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        try {
            $this->tableExists = Schema::hasTable('fanzly_campaigns');
        } catch (Throwable) {
            $this->tableExists = false;
        }

        return $this->tableExists;
    }
}

