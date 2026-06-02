<?php

class ItxchatbotRotatingAiClient
{
    protected $registry;
    protected $config;
    protected $log;
    protected $keyRepo;

    public function __construct($registry)
    {
        $this->registry = $registry;
        $this->config   = $registry->get('config');
        $this->log      = $registry->get('log');

        $this->keyRepo  = new ItxchatbotApiKeyRepository($registry);
    }

    public function ask(array $messages, array $options = []): string
    {
        $provider = $options['provider'] ?? $this->config->get('module_itxchatbot_api_provider') ?? 'openai';
        $model    = $options['model']    ?? $this->config->get('module_itxchatbot_model')       ?: 'gpt-4.1-mini';

        $provider = (string)$provider;
        $model    = (string)$model;

        $keys = $this->keyRepo->getAvailableKeys($provider);

        $lastException = null;

        if (!empty($keys)) {
            foreach ($keys as $row) {
                $apiKeyId = (int)$row['api_key_id'];
                $apiKey   = (string)$row['api_key'];
                $rowModel = trim((string)$row['model']);

                $modelToUse = $rowModel !== '' ? $rowModel : $model;

                try {
                    $this->log->write("[ITXCHATBOT] Using DB key #{$apiKeyId} ({$row['name']}) for provider {$provider}");
                    $answer = $this->callProvider($provider, $apiKey, $modelToUse, $messages, $options);

                    $this->keyRepo->updateLastUsed($apiKeyId);

                    return $answer;
                } catch (\Exception $e) {
                    $lastException = $e;
                    $this->log->write("[ITXCHATBOT] Key #{$apiKeyId} failed: " . $e->getMessage());

                    if ($this->isQuotaError($e, $provider)) {
                        $this->log->write("[ITXCHATBOT] Marking key #{$apiKeyId} as exhausted (quota/rate limit) for provider {$provider}");
                        $this->keyRepo->markExhausted($apiKeyId, $e->getMessage());
                    }
                    continue;
                }
            }
        }

        $fallbackKey = (string)($this->config->get('module_itxchatbot_api_key') ?? '');

        if ($fallbackKey !== '') {
            try {
                $this->log->write("[ITXCHATBOT] Fallback to single config API key for provider {$provider}");
                return $this->callProvider($provider, $fallbackKey, $model, $messages, $options);
            } catch (\Exception $e) {
                $lastException = $e;
                $this->log->write('[ITXCHATBOT] Fallback config key failed: ' . $e->getMessage());
            }
        }

        $baseMessage = 'No working AI API key available for provider: ' . $provider;

        if ($lastException instanceof \Exception) {
            throw new \Exception($baseMessage . ' | last error: ' . $lastException->getMessage(), $lastException->getCode(), $lastException);
        }

        throw new \Exception($baseMessage);
    }

    protected function callProvider(string $provider, string $apiKey, string $model, array $messages, array $options = []): string
    {
        $provider = strtolower($provider);

        switch ($provider) {
            case 'openai':
                return $this->callOpenAI($apiKey, $model, $messages, $options);
            case 'gemini':
                return $this->callGemini($apiKey, $model, $messages, $options);
            case 'cloudflare':
                return $this->callCloudflare($apiKey, $model, $messages, $options);
            default:
                throw new \Exception('Provider not implemented: ' . $provider);
        }
    }

    protected function callOpenAI(string $apiKey, string $model, array $messages, array $options = []): string
    {
        $baseUrl = $options['openai_base_url'] ?? 'https://api.openai.com/v1';
        $url     = rtrim($baseUrl, '/') . '/chat/completions';

        $payload = [
            'model'    => $model,
            'messages' => $messages,
        ];

        if (isset($options['temperature'])) {
            $payload['temperature'] = (float)$options['temperature'];
        }
        if (isset($options['max_tokens'])) {
            $payload['max_tokens'] = (int)$options['max_tokens'];
        }

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 60,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \Exception('OpenAI cURL error: ' . $err);
        }

        curl_close($ch);

        $data = json_decode($body, true);

        if ($httpCode !== 200) {
            $errMsg  = isset($data['error']['message']) ? (string)$data['error']['message'] : 'HTTP ' . $httpCode;
            $errType = isset($data['error']['type']) ? (string)$data['error']['type'] : '';

            throw new \Exception("OpenAI error ({$errType}): {$errMsg}", $httpCode);
        }

        if (!empty($data['choices'][0]['message']['content'])) {
            return (string)$data['choices'][0]['message']['content'];
        }

        throw new \Exception('OpenAI empty response');
    }

    protected function callGemini(string $apiKey, string $model, array $messages, array $options = []): string
    {
        $baseUrl = $options['gemini_base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta';
        $url     = rtrim($baseUrl, '/') . '/models/' . rawurlencode($model) . ':generateContent?key=' . urlencode($apiKey);

        $contents = $this->buildGeminiContents($messages);

        $payload = [
            'contents' => $contents,
        ];

        if (isset($options['temperature']) || isset($options['max_tokens'])) {
            $payload['generationConfig'] = [];
            if (isset($options['temperature'])) {
                $payload['generationConfig']['temperature'] = (float)$options['temperature'];
            }
            if (isset($options['max_tokens'])) {
                $payload['generationConfig']['maxOutputTokens'] = (int)$options['max_tokens'];
            }
        }

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
            ],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 60,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \Exception('Gemini cURL error: ' . $err);
        }

        curl_close($ch);

        $data = json_decode($body, true);

        if ($httpCode !== 200) {
            $errMsg = isset($data['error']['message']) ? (string)$data['error']['message'] : 'HTTP ' . $httpCode;
            throw new \Exception("Gemini error: {$errMsg}", $httpCode);
        }

        if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            return (string)$data['candidates'][0]['content']['parts'][0]['text'];
        }

        throw new \Exception('Gemini empty response');
    }

    protected function callCloudflare(string $apiKey, string $model, array $messages, array $options = []): string
    {
        $accountId = $options['cloudflare_account_id'] ?? $this->config->get('module_itxchatbot_cloudflare_account_id');

        if (!$accountId) {
            throw new \Exception('Cloudflare account ID is not configured');
        }

        $baseUrl = $options['cloudflare_base_url'] ?? 'https://api.cloudflare.com/client/v4';
        $url     = rtrim($baseUrl, '/') . '/accounts/' . rawurlencode($accountId) . '/ai/run/' . rawurlencode($model);

        $payload = [
            'messages' => $messages,
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization' => 'Bearer ' . $apiKey,
            ],
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 60,
        ]);

        $body     = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new \Exception('Cloudflare cURL error: ' . $err);
        }

        curl_close($ch);

        $data = json_decode($body, true);

        if ($httpCode !== 200 || (isset($data['success']) && !$data['success'])) {
            $errMsg = 'HTTP ' . $httpCode;
            if (isset($data['errors'][0]['message'])) {
                $errMsg = (string)$data['errors'][0]['message'];
            } elseif (isset($data['error'])) {
                $errMsg = is_string($data['error']) ? $data['error'] : json_encode($data['error']);
            }
            throw new \Exception("Cloudflare error: {$errMsg}", $httpCode);
        }

        if (!empty($data['result']['response'])) {
            return (string)$data['result']['response'];
        }

        if (!empty($data['result']['output_text'])) {
            return (string)$data['result']['output_text'];
        }

        throw new \Exception('Cloudflare empty response');
    }

    protected function buildGeminiContents(array $messages): array
    {
        $contents = [];

        foreach ($messages as $msg) {
            if (!isset($msg['content']) || !is_string($msg['content'])) {
                continue;
            }

            $role = isset($msg['role']) ? strtolower((string)$msg['role']) : 'user';

            if ($role === 'assistant') {
                $geminiRole = 'model';
            } else {
                $geminiRole = 'user';
            }

            $contents[] = [
                'role'  => $geminiRole,
                'parts' => [
                    ['text' => $msg['content']],
                ],
            ];
        }

        return $contents;
    }

    protected function isQuotaError(\Exception $e, string $provider): bool
    {
        $msg  = strtolower($e->getMessage());
        $code = (int)$e->getCode();
        $provider = strtolower($provider);

        if ($code === 429) {
            return true;
        }

        $limitKeywords = [
            'insufficient_quota',
            'exceeded your current quota',
            'rate_limit',
            'quota',
            'too many requests',
            'limit',
            'exhausted',
        ];

        foreach ($limitKeywords as $keyword) {
            if (str_contains($msg, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
