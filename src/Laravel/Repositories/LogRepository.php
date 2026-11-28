<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Stores and queries Fanzly API activity logs with safe fallback if table is missing.
 */
class LogRepository
{
    private ?bool $tableExists = null;

    /**
     * @param  array<string, mixed>  $requestPayload
     * @param  array<string, mixed>  $responsePayload
     */
    public function record(
        string $type,
        ?string $phone,
        string|int|null $messageId,
        ?string $senderType,
        string $status,
        int $latencyMs = 0,
        array $requestPayload = [],
        array $responsePayload = [],
        ?string $errorMessage = null,
    ): void {
        if (!$this->hasTable()) {
            return;
        }

        try {
            $now = date('Y-m-d H:i:s');
            DB::table('fanzly_logs')->insert([
                'type' => $type,
                'phone' => $phone,
                'message_id' => $messageId !== null ? (string) $messageId : null,
                'sender_type' => $senderType,
                'status' => $status,
                'latency_ms' => $latencyMs,
                'request_payload' => json_encode($requestPayload, JSON_UNESCAPED_UNICODE),
                'response_payload' => json_encode($responsePayload, JSON_UNESCAPED_UNICODE),
                'error_message' => $errorMessage,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (Throwable) {
            // Do not fail API calls if logging fails.
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 25, ?string $type = null): array
    {
        if (!$this->hasTable()) {
            return [];
        }

        try {
            $query = DB::table('fanzly_logs')->orderByDesc('id')->limit($limit);
            if ($type !== null && $type !== '') {
                $query->where('type', $type);
            }

            return array_map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'type' => (string) $row->type,
                'phone' => $row->phone,
                'message_id' => $row->message_id,
                'sender_type' => $row->sender_type,
                'status' => (string) $row->status,
                'latency_ms' => (int) $row->latency_ms,
                'error_message' => $row->error_message,
                'created_at' => (string) $row->created_at,
            ], $query->get()->all());
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{total_otp: int, total_whatsapp: int, total_campaigns: int, total_success: int}
     */
    public function stats(): array
    {
        if (!$this->hasTable()) {
            return [
                'total_otp' => 0,
                'total_whatsapp' => 0,
                'total_campaigns' => 0,
                'total_success' => 0,
            ];
        }

        try {
            return [
                'total_otp' => (int) DB::table('fanzly_logs')->whereIn('type', ['otp_send', 'otp_verify'])->count(),
                'total_whatsapp' => (int) DB::table('fanzly_logs')->where('type', 'whatsapp_send')->count(),
                'total_campaigns' => Schema::hasTable('fanzly_campaigns')
                    ? (int) DB::table('fanzly_campaigns')->count()
                    : 0,
                'total_success' => (int) DB::table('fanzly_logs')
                    ->whereIn('status', ['queued', 'sent', 'delivered', 'verified', 'success', 'connected', 'active'])
                    ->count(),
            ];
        } catch (Throwable) {
            return [
                'total_otp' => 0,
                'total_whatsapp' => 0,
                'total_campaigns' => 0,
                'total_success' => 0,
            ];
        }
    }

    public function updateStatusByMessageId(string $messageId, string $status): void
    {
        if (!$this->hasTable()) {
            return;
        }

        try {
            DB::table('fanzly_logs')
                ->where('message_id', $messageId)
                ->update([
                    'status' => $status,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        } catch (Throwable) {
            // Ignore logging update failure.
        }
    }

    private function hasTable(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        try {
            $this->tableExists = Schema::hasTable('fanzly_logs');
        } catch (Throwable) {
            $this->tableExists = false;
        }

        return $this->tableExists;
    }
}

