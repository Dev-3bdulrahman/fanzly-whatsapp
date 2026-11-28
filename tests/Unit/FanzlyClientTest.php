<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Tests\Unit;

use Fanzly\WhatsApp\Client\FanzlyClient;
use Fanzly\WhatsApp\Contracts\HttpTransportInterface;
use Fanzly\WhatsApp\Exceptions\FanzlyAuthenticationException;
use Fanzly\WhatsApp\Exceptions\FanzlyValidationException;
use Fanzly\WhatsApp\Http\HttpResponse;
use Fanzly\WhatsApp\Shortcodes\ShortcodeRenderer;
use PHPUnit\Framework\TestCase;

class FanzlyClientTest extends TestCase
{
    public function test_verify_connection_succeeds_on_404_probe(): void
    {
        $transport = new class implements HttpTransportInterface {
            public array $calls = [];

            public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse
            {
                $this->calls[] = compact('method', 'url', 'headers', 'body');

                return new HttpResponse(404, ['error' => 'Message not found'], '{"error":"Message not found"}', 45);
            }
        };

        $client = new FanzlyClient('valid_token', 'https://fanzly.net', $transport);
        $result = $client->verifyConnection();

        $this->assertTrue($result['connected']);
        $this->assertTrue($result['authenticated']);
        $this->assertSame(45, $result['latency_ms']);
        $this->assertSame('Bearer valid_token', $transport->calls[0]['headers']['Authorization']);
    }

    public function test_verify_connection_reports_invalid_token_on_401(): void
    {
        $transport = new class implements HttpTransportInterface {
            public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse
            {
                return new HttpResponse(401, ['error' => 'Invalid API Key'], '{"error":"Invalid API Key"}', 30);
            }
        };

        $client = new FanzlyClient('bad_token', 'https://fanzly.net', $transport);
        $result = $client->verifyConnection();

        $this->assertTrue($result['connected']);
        $this->assertFalse($result['authenticated']);
        $this->assertSame('Invalid API Key', $result['message']);
    }

    public function test_send_otp_and_verify_otp_and_send_whatsapp(): void
    {
        $transport = new class implements HttpTransportInterface {
            public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse
            {
                if (str_ends_with($url, '/api/v1/otp/send')) {
                    return new HttpResponse(200, ['status' => 'success', 'message_id' => 'otp_123', 'status_text' => 'queued'], '', 20);
                }
                if (str_ends_with($url, '/api/v1/otp/verify')) {
                    return new HttpResponse(200, ['success' => true, 'message' => 'OTP verified successfully'], '', 22);
                }
                if (str_ends_with($url, '/api/v1/whatsapp/send')) {
                    return new HttpResponse(200, ['status' => 'success', 'message_id' => 196, 'status_text' => 'queued'], '', 18);
                }
                if (str_ends_with($url, '/api/v1/whatsapp/status/196')) {
                    return new HttpResponse(200, ['id' => 196, 'status' => 'sent', 'sent_at' => '2026-11-27T19:47:33Z', 'delivered_at' => null], '', 15);
                }

                return new HttpResponse(404, [], '');
            }
        };

        $client = new FanzlyClient('tok', 'https://fanzly.net', $transport);

        $otp = $client->sendOtp('+201000000001', 6, true);
        $this->assertSame('otp_123', $otp['message_id']);

        $verify = $client->verifyOtp('+201000000001', '123456');
        $this->assertTrue($verify['success']);

        $waCheck = $client->verifyWhatsAppNumber('+201000000001', 'Ping', 1, 0);
        $this->assertTrue($waCheck['active']);
        $this->assertSame('sent', $waCheck['status']);
        $this->assertSame(196, $waCheck['message_id']);
    }

    public function test_send_campaign_personalizes_and_counts_results(): void
    {
        $transport = new class implements HttpTransportInterface {
            public array $bodies = [];

            public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse
            {
                $this->bodies[] = $body;
                if ($body['phone'] === '+201000000002') {
                    return new HttpResponse(422, ['message' => 'Invalid phone'], '');
                }

                return new HttpResponse(200, ['status' => 'success', 'message_id' => 200, 'status_text' => 'queued'], '');
            }
        };

        $client = new FanzlyClient('tok', 'https://fanzly.net', $transport);
        $summary = $client->sendCampaign(
            recipients: [
                ['phone' => '+201000000001', 'name' => 'John Doe'],
                ['phone' => '+201000000002', 'name' => 'Jane Doe'],
            ],
            messageTemplate: 'Hello {name} ({phone})',
            delayMs: 0,
        );

        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $summary['sent']);
        $this->assertSame(1, $summary['failed']);
        $this->assertSame('Hello John Doe (+201000000001)', $transport->bodies[0]['message']);
        $this->assertSame('custom', $transport->bodies[0]['sender_type']);
    }

    public function test_empty_token_throws_authentication_exception(): void
    {
        $this->expectException(FanzlyAuthenticationException::class);

        $client = new FanzlyClient('');
        $client->sendOtp('+201000000001');
    }

    public function test_invalid_phone_throws_validation_exception(): void
    {
        $this->expectException(FanzlyValidationException::class);

        $client = new FanzlyClient('tok');
        $client->sendOtp('12');
    }

    public function test_shortcode_parser_and_verification_token(): void
    {
        $renderer = new ShortcodeRenderer();
        $token = $renderer->createVerificationToken('+201000000001', 'secret-key', 300);

        $this->assertTrue($renderer->verifyVerificationToken('+201000000001', $token, 'secret-key'));
        $this->assertFalse($renderer->verifyVerificationToken('+201099999999', $token, 'secret-key'));
        $this->assertFalse($renderer->verifyVerificationToken('+201000000001', $token, 'wrong-key'));

        $parsed = $renderer->parseContent('Before [fanzly_register_otp length="6"] After', fn ($tag, $attrs) => "WIDGET:{$tag}:{$attrs['length']}");
        $this->assertSame('Before WIDGET:fanzly_register_otp:6 After', $parsed);
    }
}
