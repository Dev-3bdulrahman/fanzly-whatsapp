<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Persists Fanzly package settings in the `fanzly_settings` table,
 * falling back cleanly to a JSON file if migrations have not been executed yet.
 */
class SettingsRepository
{
    private ?bool $tableExists = null;

    public function __construct(
        private readonly string $fallbackPath,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'base_url' => (string) config('fanzly.base_url', 'https://fanzly.net'),
            'api_token' => (string) config('fanzly.api_token', ''),
            'default_country_code' => (string) config('fanzly.default_country_code', '+20'),
            'default_test_phone' => (string) config('fanzly.default_test_phone', ''),
            'otp_on_registration' => (bool) config('fanzly.otp.on_registration', false),
            'otp_on_login' => (bool) config('fanzly.otp.on_login', false),
            'otp_on_reset' => (bool) config('fanzly.otp.on_reset', false),
            'otp_length' => (int) config('fanzly.otp.length', 6),
            'otp_numeric' => (bool) config('fanzly.otp.numeric', true),
            'otp_resend_cooldown' => (int) config('fanzly.otp.resend_cooldown', 60),
            'otp_token_ttl' => (int) config('fanzly.otp.token_ttl', 900),
            'campaign_delay_ms' => (int) config('fanzly.campaigns.delay_ms', 350),
            'campaign_use_queue' => (bool) config('fanzly.campaigns.use_queue', false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = $this->hasTable() ? $this->readFromDb() : $this->readFromFile();

        return array_merge($this->defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function saveMany(array $values): array
    {
        $allowed = array_keys($this->defaults());
        $filtered = array_intersect_key($values, array_flip($allowed));

        $normalized = [];
        foreach ($filtered as $key => $value) {
            $normalized[$key] = $this->castSetting($key, $value);
        }

        if ($this->hasTable()) {
            $now = date('Y-m-d H:i:s');
            foreach ($normalized as $key => $value) {
                $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
                $exists = DB::table('fanzly_settings')->where('key', $key)->exists();
                if ($exists) {
                    DB::table('fanzly_settings')->where('key', $key)->update([
                        'value' => $encoded,
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('fanzly_settings')->insert([
                        'key' => $key,
                        'value' => $encoded,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        } else {
            $current = $this->readFromFile();
            $merged = array_merge($current, $normalized);
            $dir = dirname($this->fallbackPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($this->fallbackPath, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return $this->all();
    }

    private function castSetting(string $key, mixed $value): mixed
    {
        return match ($key) {
            'otp_on_registration', 'otp_on_login', 'otp_on_reset', 'otp_numeric', 'campaign_use_queue' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'otp_length', 'otp_resend_cooldown', 'otp_token_ttl', 'campaign_delay_ms' => (int) $value,
            default => trim((string) $value),
        };
    }

    private function hasTable(): bool
    {
        if ($this->tableExists !== null) {
            return $this->tableExists;
        }

        try {
            $this->tableExists = Schema::hasTable('fanzly_settings');
        } catch (Throwable) {
            $this->tableExists = false;
        }

        return $this->tableExists;
    }

    /**
     * @return array<string, mixed>
     */
    private function readFromDb(): array
    {
        try {
            $rows = DB::table('fanzly_settings')->get(['key', 'value']);
            $result = [];
            foreach ($rows as $row) {
                $decoded = json_decode((string) $row->value, true);
                $result[$row->key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
            }

            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readFromFile(): array
    {
        if (!is_file($this->fallbackPath)) {
            return [];
        }

        $content = @file_get_contents($this->fallbackPath);
        if (!is_string($content) || $content === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        return is_array($decoded) ? $decoded : [];
    }
}

