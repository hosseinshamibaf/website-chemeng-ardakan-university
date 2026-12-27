<?php

declare(strict_types=1);

require_once __DIR__ . '/../AIProviderInterface.php';

final class CloudflareWorkersAIProvider implements AIProviderInterface
{
    private string $accountId;
    private string $apiToken;
    private string $model;

    public function __construct()
    {
        if (
            !defined('CLOUDFLARE_ACCOUNT_ID') ||
            !defined('CLOUDFLARE_API_TOKEN') ||
            !defined('CLOUDFLARE_MODEL')
        ) {
            throw new RuntimeException(
                'Cloudflare configuration is missing.'
            );
        }

        $this->accountId = CLOUDFLARE_ACCOUNT_ID;
        $this->apiToken = CLOUDFLARE_API_TOKEN;
        $this->model = CLOUDFLARE_MODEL;

        if (
            $this->accountId === '' ||
            $this->apiToken === '' ||
            $this->model === ''
        ) {
            throw new RuntimeException(
                'Cloudflare configuration is incomplete.'
            );
        }
    }

    public function generate(array $messages): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException(
                'PHP cURL extension is not available.'
            );
        }

        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/ai/run/%s',
            $this->accountId,
            $this->model
        );

        $payload = json_encode(
            [
                'messages' => $messages,
                'max_tokens' => 1024,
                'temperature' => 0.3,
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Could not initialize Cloudflare request.'
            );
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
        ]);

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        curl_close($ch);

        if ($response === false) {
            error_log(
                'KIMIA Cloudflare cURL error: ' . $curlError
            );

            throw new RuntimeException(
                'Could not connect to Cloudflare AI.'
            );
        }

        try {
            $data = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            error_log(
                'KIMIA Cloudflare returned invalid JSON. HTTP: '
                . $httpCode
            );

            throw new RuntimeException(
                'Invalid response received from Cloudflare.'
            );
        }

        if (
            $httpCode < 200 ||
            $httpCode >= 300 ||
            !is_array($data) ||
            ($data['success'] ?? false) !== true
        ) {
            error_log(
                'KIMIA Cloudflare API error. HTTP: ' . $httpCode
            );

            throw new RuntimeException(
                'Cloudflare AI request failed.'
            );
        }

        $answer = $data['result']['response'] ?? null;

        if (!is_string($answer) || trim($answer) === '') {
            throw new RuntimeException(
                'Cloudflare returned an empty response.'
            );
        }

        return trim($answer);
    }
}
