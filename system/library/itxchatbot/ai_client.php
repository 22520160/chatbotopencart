<?php

namespace ItxChatbot;

class AiClient
{
    private $api_provider;
    private $api_key;
    private $model;
    private $cloudflare_account_id;
    private $ollama_server_url;
    private $base_url;
    private $headers;

    public function __construct($api_provider, $api_key, $model, $cloudflare_account_id = null, $ollama_server_url = null)
    {
        $this->api_provider = $api_provider;
        $this->api_key = $api_key;
        $this->model = $model;
        $this->cloudflare_account_id = $cloudflare_account_id;
        $this->ollama_server_url = $ollama_server_url;

        $this->initializeProvider();
    }

    private function initializeProvider()
    {
        switch ($this->api_provider) {
            case 'openai':
                $this->base_url = 'https://api.openai.com/v1/chat/completions';
                $this->headers = [
                    'Authorization: Bearer ' . $this->api_key,
                    'Content-Type: application/json'
                ];
                break;

            case 'claude':
                $this->base_url = 'https://api.anthropic.com/v1/messages';
                $this->headers = [
                    'x-api-key: ' . $this->api_key,
                    'Content-Type: application/json',
                    'anthropic-version: 2023-06-01'
                ];
                break;

            case 'gemini':
                $this->base_url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $this->model . ':generateContent';
                $this->headers = [
                    'Content-Type: application/json'
                ];
                break;

            case 'cloudflare':
                // Auto-add @cf/ prefix if not present
                if (strpos($this->model, '@cf/') !== 0 && strpos($this->model, '@hf/') !== 0) {
                    $this->model = '@cf/meta/' . $this->model;
                }
                
                // Don't validate account ID here, validate when actually sending
                $this->base_url = 'https://api.cloudflare.com/client/v4/accounts/{account_id}/ai/run/' . $this->model;
                $this->headers = [
                    'Authorization: Bearer ' . $this->api_key,
                    'Content-Type: application/json'
                ];
                break;

            case 'ollama':
                // Use provided server URL or default
                $server_url = $this->ollama_server_url ?: 'http://localhost:11434';
                $this->base_url = rtrim($server_url, '/') . '/api/chat';
                $this->headers = [
                    'Content-Type: application/json'
                ];
                break;

            default:
                throw new \Exception('Unsupported API provider: ' . $this->api_provider);
        }
    }

    public function sendMessage($message, $context = [], $system_prompt = null)
    {
        try {
            if (is_array($context)) {
                $context_text = implode("\n", $context);
            } else {
                $context_text = (string) $context;
            }

            // Full prompt with context and user message
            $full_prompt = "DATABASE CONTEXT:\n" . $context_text .
                "\n\nUSER MESSAGE:\n" . $message .
                "\n\nYou MUST include every single product from the database context above in your answer. " .
                "Do not skip or summarize any. List all items exactly as shown, with their full names and prices. " .
                "You MUST NOT mention or describe any product name, model, specification, or price that does not appear in the DATABASE CONTEXT. " .
                "If the user asks about a product that is missing from the DATABASE CONTEXT, clearly say the store currently has no information about it instead of guessing.";

            // Log full prompt for debugging
            if (function_exists('error_log')) {
                error_log("=== [AIClient] FULL PROMPT ===\n" . $full_prompt);
            }

            // Payload construction
            $payload = $this->buildPayload($full_prompt, $system_prompt);

            $response = $this->makeRequest($payload);

            return $this->parseResponse($response);
        } catch (\Exception $e) {
            error_log("[AIClient] Error: " . $e->getMessage());
            throw new \Exception('AI API Error: ' . $e->getMessage());
        }
    }

    private function makeRequest($payload)
    {
        $url = $this->base_url;

        // For Cloudflare, validate account ID and build URL
        if ($this->api_provider === 'cloudflare') {
            if (!$this->cloudflare_account_id) {
                throw new \Exception('Cloudflare Account ID is required for Cloudflare Workers AI');
            }
            $url = str_replace('{account_id}', $this->cloudflare_account_id, $url);
        }

        // For Gemini, add API key as query parameter
        if ($this->api_provider === 'gemini') {
            $url .= '?key=' . $this->api_key;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        $json_payload = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json_payload === false) {
            throw new \Exception('Failed to encode request payload: ' . json_last_error_msg());
        }

        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $this->headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        $ch = null;

        if ($error) {
            throw new \Exception('cURL Error: ' . $error);
        }

        if ($http_code !== 200) {
            $error_data = json_decode($response, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'HTTP Error ' . $http_code;
            throw new \Exception($error_message);
        }

        return json_decode($response, true);
    }

    private function parseResponse($response)
    {
        switch ($this->api_provider) {
            case 'openai':
                if (isset($response['choices'][0]['message']['content'])) {
                    return trim($response['choices'][0]['message']['content']);
                }
                break;

            case 'claude':
                if (isset($response['content'][0]['text'])) {
                    return trim($response['content'][0]['text']);
                }
                break;

            case 'gemini':
                $answer = null;

                if (isset($response['candidates'][0]['content']['parts'])) {
                    foreach ((array)$response['candidates'][0]['content']['parts'] as $part) {
                        if (isset($part['text'])) {
                            $answer = trim($part['text']);
                            break;
                        }
                    }
                }

                if ($answer !== null) {
                    $finish_reason = $response['candidates'][0]['finishReason'] ?? '';
                    if ($finish_reason === 'MAX_TOKENS') {
                        $answer .= "\n\n(Hint: response was truncated; ask me to continue if you need more details.)";
                    }
                    return $answer;
                }

                if (isset($response['promptFeedback']['blockReason'])) {
                    throw new \Exception('Gemini blocked response: ' . $response['promptFeedback']['blockReason']);
                }

                if (isset($response['candidates'][0]['finishReason']) && $response['candidates'][0]['finishReason'] === 'MAX_TOKENS') {
                    return "(Response was truncated; please ask me to continue.)";
                }
                break;

            case 'cloudflare':
                // Try Cloudflare native format (confirmed working)
                if (isset($response['result']['response'])) {
                    $answer = trim($response['result']['response']);
                    $finish_reason = $response['result']['metadata']['finish_reason'] ?? '';
                    if ($finish_reason === 'length') {
                        $answer .= "\n\n(Hint: responses are limited in length, ask me to 'continue' if more information is needed.)";
                    }
                    return $answer;
                }
                // Try OpenAI-compatible format as fallback
                if (isset($response['choices'][0]['message']['content'])) {
                    $answer = trim($response['choices'][0]['message']['content']);
                    $finish_reason = $response['choices'][0]['finish_reason'] ?? '';
                    if ($finish_reason === 'length') {
                        $answer .= "\n\n(Hint: responses are limited in length, ask me to 'continue' if more information is needed.)";
                    }
                    return $answer;
                }
                // Try direct result format
                if (isset($response['result']) && is_string($response['result'])) {
                    return trim($response['result']);
                }
                break;

            case 'ollama':
                if (isset($response['message']['content'])) {
                    return trim($response['message']['content']);
                }
                break;
        }

        throw new \Exception('Unexpected API response format');
    }

    /**
     * Build provider-specific payloads so field names match each API.
     */
    private function buildPayload(string $full_prompt, ?string $system_prompt): array
    {
        switch ($this->api_provider) {
            case 'gemini':
                $payload = [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $full_prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 8192,
                        'responseModalities' => ['TEXT'],
                    ],
                ];

                if (!empty($system_prompt)) {
                    $payload['systemInstruction'] = [
                        'parts' => [
                            ['text' => $system_prompt]
                        ]
                    ];
                }

                return $payload;

            default:
                $messages = [];

                if ($system_prompt !== null) {
                    $messages[] = ['role' => 'system', 'content' => $system_prompt];
                }

                $messages[] = ['role' => 'user', 'content' => $full_prompt];

                return [
                    'model' => $this->model,
                    'messages' => $messages,
                    'temperature' => 0.7,
                    'max_tokens' => 1000,
                ];
        }
    }
}
