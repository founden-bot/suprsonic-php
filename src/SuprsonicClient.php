<?php

declare(strict_types=1);

namespace Suprsonic;

final class SuprsonicClient
{
    public const DEFAULT_BASE_URL = 'https://suprsonic.ai';
    public const KEY_PAGE = 'https://suprsonic.ai/get-api-key';
    public const STARTER_PACK_URL = 'https://suprsonic.ai/get-api-key?buy_pack=starter_500&utm_campaign=out_of_credits';

    private string $apiKey;
    private string $baseUrl;
    private int $timeoutSeconds;

    /** @var callable|null */
    private $transport;

    public function __construct(
        ?string $apiKey = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        int $timeoutSeconds = 60,
        ?callable $transport = null,
    ) {
        $this->apiKey = self::resolveApiKey($apiKey);
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeoutSeconds = $timeoutSeconds;
        $this->transport = $transport;
    }

    public static function resolveApiKey(?string $explicit = null): string
    {
        if ($explicit !== null && trim($explicit) !== '') {
            return trim($explicit);
        }
        $env = getenv('SUPRSONIC_API_KEY');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }
        $xdg = getenv('XDG_CONFIG_HOME');
        $home = getenv('HOME');
        $baseDir = (is_string($xdg) && trim($xdg) !== '') ? trim($xdg) : ((is_string($home) && $home !== '') ? $home . '/.config' : '');
        if ($baseDir !== '') {
            $keyFile = $baseDir . '/suprsonic/key';
            if (is_file($keyFile)) {
                $saved = trim((string) file_get_contents($keyFile));
                if ($saved !== '') {
                    return $saved;
                }
            }
        }
        throw new SuprsonicException(
            'Missing Suprsonic API key. Set SUPRSONIC_API_KEY, run `suprsonic login`, or get 25 free credits at ' . self::KEY_PAGE,
            401,
        );
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function search(string $query, array $options = []): array
    {
        return $this->post('/v1/search', array_merge(['query' => $query, 'mode' => 'serp'], $options));
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function scrape(string $url, array $options = []): array
    {
        return $this->post('/v1/scrape', array_merge(['url' => $url, 'mode' => 'standard', 'output' => 'markdown'], $options));
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function screenshot(string $url, array $options = []): array
    {
        return $this->post('/v1/screenshots/capture', array_merge(['url' => $url, 'width' => 1280, 'height' => 720, 'format' => 'png'], $options));
    }

    /** @return array<string, mixed> */
    public function verifyEmail(string $email): array
    {
        return $this->post('/v1/emails/verify', ['email' => $email]);
    }

    /** @return array<string, mixed> */
    public function enrichCompany(string $domain, ?string $companyName = null): array
    {
        $clean = preg_replace('#^https?://#i', '', $domain) ?? $domain;
        $clean = preg_replace('#^www\.#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean)[0];
        $body = ['domain' => $clean];
        if ($companyName !== null && trim($companyName) !== '') {
            $body['company_name'] = trim($companyName);
        }
        return $this->post('/v1/companies/find', $body);
    }

    /** @return array<string, mixed> */
    public function siteIntel(string $domain, string $mode = 'tech-stack'): array
    {
        $clean = preg_replace('#^https?://#i', '', $domain) ?? $domain;
        $clean = preg_replace('#^www\.#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean)[0];
        return $this->post('/v1/sites/intel', ['domain' => $clean, 'mode' => $mode]);
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function deepResearch(string $query, array $options = []): array
    {
        return $this->post('/v1/research', array_merge(['query' => $query, 'depth' => 'standard'], $options));
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function transcribe(string $audioUrl, array $options = []): array
    {
        return $this->post('/v1/speech/transcribe', array_merge(['audio_url' => $audioUrl], $options));
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function synthesizeSpeech(string $text, array $options = []): array
    {
        return $this->post('/v1/speech/synthesize', array_merge(['text' => $text], $options));
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    public function downloadVideo(string $url, array $options = []): array
    {
        return $this->post('/v1/video/download', array_merge(['url' => $url, 'quality' => '720', 'format' => 'mp4'], $options));
    }

    /** @param array<string, mixed> $body @return array<string, mixed> */
    public function post(string $path, array $body): array
    {
        $url = $this->baseUrl . $path;
        $encoded = json_encode($body, JSON_THROW_ON_ERROR);
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent: suprsonic-php/0.1.0',
        ];

        if ($this->transport !== null) {
            [$status, $raw] = ($this->transport)($url, $encoded, $headers);
        } else {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new SuprsonicException('Failed to initialize cURL session.');
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $encoded,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
            ]);
            $raw = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if (!is_string($raw)) {
                throw new SuprsonicException('Network error: ' . $err, 0);
            }
        }

        $decoded = json_decode($raw, true);
        $payload = is_array($decoded) ? $decoded : ['raw' => $raw];

        if ($status < 200 || $status >= 300) {
            $detail = is_string($payload['detail'] ?? null)
                ? $payload['detail']
                : (is_string($payload['error'] ?? null) ? $payload['error'] : (is_string($payload['message'] ?? null) ? $payload['message'] : $raw));
            if ($status === 402) {
                $detailArr = is_array($payload['detail'] ?? null) ? $payload['detail'] : [];
                $packLink = $payload['pack_pay_link'] ?? ($detailArr['pack_pay_link'] ?? self::STARTER_PACK_URL);
                $detail .= ' | Add 500 non-expiring credits ($9): ' . (string) $packLink;
            }
            throw new SuprsonicException('HTTP ' . $status . ': ' . $detail, $status, $payload);
        }

        return $payload;
    }
}
