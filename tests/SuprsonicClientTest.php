<?php

declare(strict_types=1);

namespace Suprsonic\Tests;

use PHPUnit\Framework\TestCase;
use Suprsonic\SuprsonicClient;
use Suprsonic\SuprsonicException;

final class SuprsonicClientTest extends TestCase
{
    public function testScrapeAndVerifyEmail(): void
    {
        $seen = [];
        $client = new SuprsonicClient(
            apiKey: 'omk_test_key',
            baseUrl: 'https://suprsonic.ai',
            transport: static function (string $url, string $body, array $headers) use (&$seen): array {
                $seen[] = ['url' => $url, 'body' => json_decode($body, true), 'headers' => $headers];
                return [200, json_encode(['success' => true, 'data' => ['ok' => true]])];
            },
        );

        $res1 = $client->scrape('https://example.com');
        $res2 = $client->verifyEmail('hello@stripe.com');

        $this->assertTrue($res1['success']);
        $this->assertTrue($res2['success']);
        $this->assertSame('https://suprsonic.ai/v1/scrape', $seen[0]['url']);
        $this->assertSame('markdown', $seen[0]['body']['output']);
        $this->assertSame('https://suprsonic.ai/v1/emails/verify', $seen[1]['url']);
        $this->assertSame('hello@stripe.com', $seen[1]['body']['email']);
    }

    public function test402IncludesOutOfCreditsPackLink(): void
    {
        $client = new SuprsonicClient(
            apiKey: 'omk_test_key',
            transport: static fn (): array => [402, json_encode(['detail' => 'Insufficient credits'])],
        );

        try {
            $client->search('laravel');
            $this->fail('Expected SuprsonicException');
        } catch (SuprsonicException $e) {
            $this->assertSame(402, $e->statusCode);
            $this->assertStringContainsString('utm_campaign=out_of_credits', $e->getMessage());
        }
    }

    /** The API's answer to a key without credits, as it stood on 29 December 2026 (the link's signed part replaced). */
    public function test402SaysWhatTheApiSays(): void
    {
        $pay = 'https://suprsonic.ai/api/subscription/pack-pay/SIGNED';
        $said = "This call needs 1 credit. Keep going now: \$9 buys 500 credits once, at {$pay}.";
        $refusal = ['status' => 402, 'detail' => 'This call needs 1 credit.', 'payment_url' => $pay, 'message' => $said];
        foreach ([['success' => false, 'error' => $refusal], ['detail' => $refusal]] as $answer) {
            $client = new SuprsonicClient(
                apiKey: 'omk_test_key',
                transport: static fn (): array => [402, json_encode($answer)],
            );
            try {
                $client->search('laravel');
                $this->fail('Expected SuprsonicException');
            } catch (SuprsonicException $e) {
                $this->assertSame('HTTP 402: ' . $said, $e->getMessage());
            }
        }
    }
}
