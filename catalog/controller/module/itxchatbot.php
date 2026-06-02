<?php

namespace Opencart\Catalog\Controller\Extension\Itxchatbot\Module;

class Itxchatbot extends \Opencart\System\Engine\Controller
{

    private string $extensionPath = 'extension/itxchatbot/module/itxchatbot';

    public function index(): string
    {

        if (!$this->config->get('module_itxchatbot_status')) {
            return '';
        }

        // Load language
        $this->load->language($this->extensionPath);
        $this->getChatModel()->ensureMessageTable();

        // Get settings
        $data['welcome_message'] = $this->config->get('module_itxchatbot_welcome_message') ?: 'Xin chào! Tôi có thể giúp gì cho bạn?';
        $data['position'] = $this->config->get('module_itxchatbot_position') ?: 'bottom-right';
        $data['theme'] = $this->config->get('module_itxchatbot_theme') ?: 'blue';
        $data['icon'] = $this->config->get('module_itxchatbot_icon') ?: 'comments';

        // Generate session ID if not exists
        if (!isset($this->session->data['itxchatbot_session_id'])) {
            $this->session->data['itxchatbot_session_id'] = uniqid('chat_', true);
        }

        $data['session_id'] = $this->session->data['itxchatbot_session_id'];
        $data['customer_id'] = $this->customer->isLogged() ? $this->customer->getId() : null;

        // AJAX endpoints - using direct API
        $data['send_message_url'] = HTTP_SERVER . 'extension/itxchatbot/system/library/itxchatbot/chatbot_api.php';
        $data['get_history_url'] = $this->buildAjaxUrl('getHistory');
        $data['agent_message_url'] = $this->buildAjaxUrl('sendAgentMessage');
        $data['clear_history_url'] = $this->buildAjaxUrl('clearHistory');
        $data['end_conversation_url'] = $this->buildAjaxUrl('endConversation');
        $data['history_poll_interval'] = 5000;
        $data['submit_rating_url'] = $this->buildAjaxUrl('submitRating');

        $default_quick_queries = [
            [
                'label' => 'New products',
                'message' => 'Which new products are available in the store?'
            ],
            [
                'label'   => 'Dried fruits',
                'message' => 'Please show me the list of dried fruits and vegetables.'
            ],
            [
                'label'   => 'Frozen fruits',
                'message' => 'Please show me the list of frozen fruit products.'
            ],
            [
                'label'   => 'Frozen seafood',
                'message' => 'Please show me the list of frozen seafood products.'
            ],
            [
                'label'   => 'Canned food',
                'message' => 'Please show me the list of canned food products.'
            ],
            [
                'label' => 'Promotions',
                'message' => 'Are there any current promotions or discounts?'
            ],
            [
                'label' => 'Contact support',
                'message' => 'I would like to contact customer support.'
            ]
        ];

        $default_texts = [
            'text_ai_title' => 'AI Assistant',
            'text_agent_title' => 'Live Agent',
            'text_ai_mode' => 'AI Assistant',
            'text_agent_mode' => 'Live Agent',
            'text_agent_status_idle' => 'Send us a message and a live agent will join shortly.',
            'text_agent_status_waiting' => 'Thanks! A live agent has been notified.',
            'text_agent_status_connected' => 'You are connected with a live agent.',
            'text_agent_status_connected_named' => 'You are connected with agent {{agent_name}}.',
            'text_agent_error' => 'Unable to send your message right now. Please try again.',
            'text_quick_queries' => 'Quick Questions',
            'text_quick_hide' => 'Hide',
            'text_attachment_button' => 'Attach image',
            'text_attachment_remove' => 'Delete image',
            'text_input_placeholder' => 'Enter your message...',
            'text_powered_by' => 'Powered by AI',
            'text_clear_chat' => 'Clear chat',
            'text_agent_attachment_image' => '[Image]',
            'text_chatbot_language_label' => 'English',
            'text_chatbot_language_short' => 'EN',
            'text_contact_prompt' => 'Do you want to contact a live agent?',
            'text_contact_prompt_yes' => 'Yes',
            'text_contact_prompt_no' => 'No',
            'text_contact_prompt_confirm' => 'Agent support enabled. Tap "Live Agent" to continue.',
            'text_contact_prompt_decline' => 'No worries! Feel free to keep chatting with the AI.',
            'text_end_conversation' => 'End conversation',
            'text_end_conversation_confirm' => 'Are you sure you want to end this conversation?',
            'text_end_conversation_success' => 'Conversation ended. Thank you!',
            'text_agent_rating_star' => '★',
            'text_rating_title' => 'Rate your support experience',
            'text_rating_subtitle' => 'How satisfied were you with the live agent?',
            'text_rating_placeholder' => 'Share more details (optional)',
            'text_rating_submit' => 'Send feedback',
            'text_rating_thanks' => 'Thanks for rating our support!',
            'text_rating_error' => 'We could not submit your feedback. Please try again.',
            'text_rating_required' => 'Please pick a rating before submitting.'
        ];

        $language_keys = array_keys($default_texts);
        $current_language_texts = $this->getLanguageTexts($this->language, $language_keys, $default_texts);
        $current_quick_queries = $this->decodeQuickQueries($this->language->get('quick_queries'), $default_quick_queries);

        // UI strings for current language
        $data['text_ai_title'] = $current_language_texts['text_ai_title'];
        $data['text_agent_title'] = $current_language_texts['text_agent_title'];
        $data['text_ai_mode'] = $current_language_texts['text_ai_mode'];
        $data['text_agent_mode'] = $current_language_texts['text_agent_mode'];
        $data['text_agent_status_idle'] = $current_language_texts['text_agent_status_idle'];
        $data['text_agent_status_waiting'] = $current_language_texts['text_agent_status_waiting'];
        $data['text_agent_status_connected'] = $current_language_texts['text_agent_status_connected'];
        $data['text_agent_status_connected_named'] = $current_language_texts['text_agent_status_connected_named'];
        $data['text_agent_error'] = $current_language_texts['text_agent_error'];
        $data['text_quick_queries'] = $current_language_texts['text_quick_queries'];
        $data['text_quick_hide'] = $current_language_texts['text_quick_hide'];
        $data['text_attachment_button'] = $current_language_texts['text_attachment_button'];
        $data['text_attachment_remove'] = $current_language_texts['text_attachment_remove'];
        $data['text_input_placeholder'] = $current_language_texts['text_input_placeholder'];
        $data['text_powered_by'] = $current_language_texts['text_powered_by'];
        $data['text_clear_chat'] = $current_language_texts['text_clear_chat'];
        $data['text_agent_attachment_image'] = $current_language_texts['text_agent_attachment_image'];
        $data['text_contact_prompt'] = $current_language_texts['text_contact_prompt'];
        $data['text_contact_prompt_yes'] = $current_language_texts['text_contact_prompt_yes'];
        $data['text_contact_prompt_no'] = $current_language_texts['text_contact_prompt_no'];
        $data['text_contact_prompt_confirm'] = $current_language_texts['text_contact_prompt_confirm'];
        $data['text_contact_prompt_decline'] = $current_language_texts['text_contact_prompt_decline'];
        $data['text_end_conversation'] = $current_language_texts['text_end_conversation'];
        $data['text_end_conversation_confirm'] = $current_language_texts['text_end_conversation_confirm'];
        $data['text_end_conversation_success'] = $current_language_texts['text_end_conversation_success'];
        $data['quick_queries'] = $current_quick_queries;

        // Build language packs for client-side switching
        $language_code = $this->config->get('config_language') ?: 'en-gb';
        $language_dir = DIR_EXTENSION . 'itxchatbot/catalog/language/';
        $available_language_codes = [];

        if (is_dir($language_dir)) {
            $directories = glob($language_dir . '*', GLOB_ONLYDIR);

            if ($directories) {
                $available_language_codes = array_map(static function (string $directory): string {
                    return basename($directory);
                }, $directories);
            }
        }

        if (!in_array($language_code, $available_language_codes, true)) {
            array_unshift($available_language_codes, $language_code);
        } else {
            $available_language_codes = array_values(array_unique(array_merge([$language_code], $available_language_codes)));
        }

        $language_translations = [];

        foreach ($available_language_codes as $code) {
            if ($code === $language_code) {
                $texts = $current_language_texts;
                $quick_queries = $current_quick_queries;
            } else {
                try {
                    $language_instance = $this->createLanguage($code);
                    $language_instance->load($this->extensionPath);

                    $texts = $this->getLanguageTexts($language_instance, $language_keys, $default_texts);
                    $quick_queries = $this->decodeQuickQueries($language_instance->get('quick_queries'), $default_quick_queries);
                } catch (\Throwable $exception) {
                    $texts = $default_texts;
                    $quick_queries = $default_quick_queries;
                }
            }

            $label = $texts['text_chatbot_language_label'] ?? ($code === 'vi-vn' ? 'Tiếng Việt' : 'English');
            $short = $texts['text_chatbot_language_short'] ?? strtoupper(substr($code, 0, 2));

            $language_translations[$code] = [
                'code' => $code,
                'label' => $label,
                'short_label' => $short,
                'texts' => [
                    'aiTitle' => $texts['text_ai_title'],
                    'agentTitle' => $texts['text_agent_title'],
                    'aiMode' => $texts['text_ai_mode'],
                    'agentMode' => $texts['text_agent_mode'],
                    'agentStatusIdle' => $texts['text_agent_status_idle'],
                    'agentStatusWaiting' => $texts['text_agent_status_waiting'],
                    'agentStatusConnected' => $texts['text_agent_status_connected'],
                    'agentStatusConnectedNamed' => $texts['text_agent_status_connected_named'] ?? $texts['text_agent_status_connected'],
                    'agentError' => $texts['text_agent_error'],
                    'quickQueries' => $texts['text_quick_queries'],
                    'quickHide' => $texts['text_quick_hide'],
                    'attachmentButton' => $texts['text_attachment_button'],
                    'attachmentRemove' => $texts['text_attachment_remove'],
                    'inputPlaceholder' => $texts['text_input_placeholder'],
                    'poweredBy' => $texts['text_powered_by'],
                    'clearChat' => $texts['text_clear_chat'],
                    'imageLabel' => $texts['text_agent_attachment_image'],
                    'contactPromptQuestion' => $texts['text_contact_prompt'],
                    'contactPromptYes' => $texts['text_contact_prompt_yes'],
                    'contactPromptNo' => $texts['text_contact_prompt_no'],
                    'contactPromptConfirm' => $texts['text_contact_prompt_confirm'],
                    'contactPromptDecline' => $texts['text_contact_prompt_decline'],
                    'endConversation' => $texts['text_end_conversation'],
                    'endConversationConfirm' => $texts['text_end_conversation_confirm'],
                    'endConversationSuccess' => $texts['text_end_conversation_success'],
                ],
                'quick_queries' => $quick_queries,
            ];
        }

        $data['language_code'] = $language_code;
        $data['language_options'] = array_values(array_map(static function (array $pack): array {
            return [
                'code' => $pack['code'],
                'label' => $pack['label'],
                'short_label' => $pack['short_label'],
            ];
        }, array_filter(array_map(static function (string $code) use ($language_translations) {
            return $language_translations[$code] ?? null;
        }, $available_language_codes))));

        $data['language_translations'] = json_encode($language_translations, JSON_UNESCAPED_UNICODE);
        $data['conversation_id'] = $this->getChatModel()->getLatestConversationId($data['session_id']);
        $data['agent_rating'] = $this->getChatModel()->getAgentRating($data['session_id'], $data['conversation_id']);

        // Add CSS and JS
        $asset_version = '20250209';
        $this->document->addStyle('extension/itxchatbot/catalog/view/stylesheet/itxchatbot.css?v=' . $asset_version);
        $this->document->addScript('extension/itxchatbot/catalog/view/javascript/itxchatbot.js?v=' . $asset_version);

        return $this->load->view($this->extensionPath, $data);
    }

    public function sendMessage(): void
    {
        $this->load->language($this->extensionPath);

        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $json['error'] = 'Invalid request';
        } elseif (!isset($this->request->post['message'])) {
            $json['error'] = 'Message is required';
        } else {
            $message     = trim($this->request->post['message']);
            $session_id  = $this->request->post['session_id'] ?? '';
            $customer_id = $this->customer->isLogged() ? $this->customer->getId() : null;

            if ($session_id === '') {
                $json['error'] = 'Session ID is required';
            } elseif ($message === '') {
                $json['error'] = 'Message cannot be empty';
            } else {
                try {
                    require_once DIR_EXTENSION . 'itxchatbot/system/library/itxchatbot/api_key_repository.php';
                    require_once DIR_EXTENSION . 'itxchatbot/system/library/itxchatbot/rotating_ai_client.php';

                    $client = new \ItxchatbotRotatingAiClient($this->registry);

                    $systemPrompt = $this->config->get('module_itxchatbot_system_prompt')
                        ?: 'You are a helpful assistant for this shop.';

                    $messages = [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $message],
                    ];

                    $provider = $this->config->get('module_itxchatbot_api_provider') ?: 'gemini';
                    $model    = $this->config->get('module_itxchatbot_model') ?: (
                        $provider === 'cloudflare'
                        ? '@cf/meta/llama-3.1-8b-instruct'
                        : 'gemini-2.5-flash'
                    );

                    $options = [
                        'provider' => $provider,
                        'model'    => $model,
                    ];

                    if ($provider === 'cloudflare') {
                        $options['cloudflare_account_id'] = $this->config->get('module_itxchatbot_cloudflare_account_id');
                    }

                    $reply = $client->ask($messages, $options);

                    try {
                        $this->getChatModel()->addMessage(
                            $session_id,
                            'bot',
                            'user',
                            $message,
                            $customer_id,
                            null,
                            null,
                            'text',
                            null
                        );

                        $botRecord = $this->getChatModel()->addMessage(
                            $session_id,
                            'bot',
                            'bot',
                            $reply,
                            $customer_id,
                            null,
                            null,
                            'text',
                            null
                        );

                        $json['success']   = true;
                        $json['response']  = $reply;
                        $json['timestamp'] = date('H:i');
                        $json['bot_message_id'] = isset($botRecord['id']) ? (int)$botRecord['id'] : 0;
                    } catch (\Exception $e) {
                        $this->log->write('[ITXCHATBOT] DB log error: ' . $e->getMessage());

                        $json['success']   = true;
                        $json['response']  = $reply;
                        $json['timestamp'] = date('H:i');
                    }
                } catch (\Exception $e) {
                    $this->log->write('[ITXCHATBOT] AI error: ' . $e->getMessage());
                    $json['error'] = 'Xin lỗi, AI đang gặp sự cố. Vui lòng thử lại sau.';
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }


    public function endConversation(): void
    {
        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $json['error'] = 'Invalid request';
        } elseif (empty($this->request->post['session_id'])) {
            $json['error'] = 'Session ID required';
        } else {
            $session_id = $this->request->post['session_id'];
            $conversation_id = isset($this->request->post['conversation_id'])
                ? (int)$this->request->post['conversation_id']
                : 0;
            $customer_id = $this->customer->isLogged() ? $this->customer->getId() : null;
            $current_conversation_id = $this->getChatModel()->getLatestConversationId($session_id);

            if ($conversation_id > 0 && $conversation_id !== $current_conversation_id) {
                $json['error'] = 'Conversation has changed. Please refresh the chat before ending it.';
            } else {
                try {
                    $end_message = $this->getChatModel()->addMessage(
                        $session_id,
                        'agent',
                        'bot',
                        'Conversation has been ended by user.',
                        $customer_id,
                        null,
                        null,
                        'text',
                        null
                    );

                    $conversation_id = $this->getChatModel()->endConversation($session_id);

                    $json['success'] = true;
                    $json['message'] = 'Conversation ended successfully';
                    $json['conversation_id'] = $conversation_id;
                    $json['end_message_id'] = isset($end_message['id']) ? (int)$end_message['id'] : 0;
                } catch (\Exception $e) {
                    $json['error'] = $e->getMessage();
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function getHistory(): void
    {
        $json = [];

        if (!isset($this->request->get['session_id'])) {
            $json['error'] = 'Session ID required';
        } else {
            $session_id = $this->request->get['session_id'];
            $last_id = isset($this->request->get['last_id']) ? (int)$this->request->get['last_id'] : 0;

            try {
                $result = $this->getChatModel()->getMessages($session_id, $last_id);

                $messages = array_map(function (array $message): array {
                    $message['attachment_url'] = $this->buildAttachmentUrl($message['attachment'] ?? null);
                    return $message;
                }, $result['messages']);

                $conversation_id = isset($result['conversation_id']) && (int)$result['conversation_id'] > 0
                    ? (int)$result['conversation_id']
                    : $this->getChatModel()->getLatestConversationId($session_id);

                $json['success'] = true;
                $json['messages'] = $messages;
                $json['last_id'] = $result['last_id'];
                $json['conversation_status'] = $this->getChatModel()->getConversationStatus($session_id);
                $json['conversation_id'] = $conversation_id;
                $rating = $this->getChatModel()->getAgentRating($session_id, $conversation_id);
                if ($rating) {
                    $json['rating'] = $rating;
                }
                if (!empty($result['agent_summary'])) {
                    $json['agent_summary'] = $result['agent_summary'];
                }
            } catch (\Exception $e) {
                $json['error'] = $e->getMessage();
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function submitRating(): void
    {
        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $json['error'] = 'Invalid request';
        } else {
            $session_id = isset($this->request->post['session_id']) ? trim($this->request->post['session_id']) : '';
            $score = isset($this->request->post['score']) ? (int)$this->request->post['score'] : 0;
            $comment = isset($this->request->post['comment']) ? trim($this->request->post['comment']) : '';
            $conversation_id = isset($this->request->post['conversation_id']) ? (int)$this->request->post['conversation_id'] : 0;

            if ($session_id === '') {
                $json['error'] = 'Session ID is required';
            } elseif ($score < 1 || $score > 5) {
                $json['error'] = 'Rating must be between 1 and 5';
            } else {
                $status = $this->getChatModel()->getConversationStatus($session_id);
                $latest_conversation_id = $this->getChatModel()->getLatestConversationId($session_id);

                if ($status !== 'ended') {
                    $json['error'] = 'Please end the conversation before sending a rating.';
                } elseif ($conversation_id > 0 && $conversation_id !== $latest_conversation_id) {
                    $json['error'] = 'Conversation has changed. Please refresh the chat and try again.';
                } else {
                    $conversation_id = $latest_conversation_id;
                    $customer_id = $this->customer->isLogged() ? (int)$this->customer->getId() : null;
                    $clean_comment = $comment !== '' ? $this->sanitizeComment($comment) : null;

                    try {
                        $rating = $this->getChatModel()->saveAgentRating($session_id, $score, $clean_comment, $customer_id, $conversation_id);
                        $json['success'] = true;
                        $json['rating'] = $rating;
                        $json['conversation_id'] = $conversation_id;
                        if (!empty($rating['agent_id'])) {
                            $summary = $this->getChatModel()->getAgentRatingSummaryByAgentId((int)$rating['agent_id']);
                            if ($summary) {
                                $json['agent_summary'] = $summary;
                            }
                        }
                    } catch (\Exception $e) {
                        $json['error'] = $e->getMessage();
                    }
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function sendAgentMessage(): void
    {
        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $json['error'] = 'Invalid request';
        } else {
            $message = isset($this->request->post['message']) ? trim($this->request->post['message']) : '';
            $session_id = $this->request->post['session_id'] ?? '';
            $attachment_path = null;
            $has_file = !empty($this->request->files['attachment']['name'] ?? null);

            if ($session_id === '') {
                $json['error'] = 'Session ID is required';
            } else {
                $conversationStatus = $this->getChatModel()->getConversationStatus($session_id);

                if ($conversationStatus === 'ended') {
                    $json['error'] = 'This conversation has been ended. Please start a new conversation if you need further assistance.';
                } elseif ($message === '' && !$has_file) {
                    $json['error'] = 'Message or attachment is required';
                } else {
                    if ($has_file) {
                        try {
                            $attachment_path = $this->uploadAttachment($this->request->files['attachment']);
                        } catch (\Exception $e) {
                            $json['error'] = $e->getMessage();
                        }
                    }

                    if (!isset($json['error'])) {
                        $customer_id = $this->customer->isLogged() ? (int)$this->customer->getId() : null;
                        $message_type = $attachment_path !== null ? 'image' : 'text';

                        $record = $this->getChatModel()->addMessage(
                            $session_id,
                            'agent',
                            'user',
                            $message,
                            $customer_id,
                            null,
                            null,
                            $message_type,
                            $attachment_path
                        );

                        $record['attachment_url'] = $this->buildAttachmentUrl($record['attachment'] ?? null);

                        $json['success'] = true;
                        $json['message'] = $record;
                    }
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function clearHistory(): void
    {
        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST' || empty($this->request->post['session_id'])) {
            $json['error'] = 'Session ID required';
        } else {
            $session_id = $this->request->post['session_id'];
            $this->getChatModel()->clearHistory($session_id);

            $json['success'] = true;
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }
    private function getChatModel(): \Opencart\Catalog\Model\Extension\Itxchatbot\Chat
    {
        static $model = null;

        if ($model === null) {
            $model_path = DIR_EXTENSION . 'itxchatbot/catalog/model/extension/itxchatbot/chat.php';

            if (!is_file($model_path)) {
                throw new \Exception('Chat model not found at ' . $model_path);
            }

            require_once $model_path;

            $model = new \Opencart\Catalog\Model\Extension\Itxchatbot\Chat($this->registry);
        }

        return $model;
    }

    private function buildAjaxUrl(string $method, array $params = []): string
    {
        $baseUrl = (string)($this->config->get('site_url') ?: HTTP_SERVER);
        $baseUrl = rtrim($baseUrl, '/');
        $route = $this->extensionPath . '|' . ltrim($method, '|');

        $url = $baseUrl . '/index.php?route=' . $route;

        if (!empty($params)) {
            $query = http_build_query($params);
            if ($query !== '') {
                $url .= '&' . $query;
            }
        }

        return $url;
    }

    private function uploadAttachment(array $file): string
    {
        $errorCode = isset($file['error']) ? (int)$file['error'] : UPLOAD_ERR_NO_FILE;
        if ($errorCode !== UPLOAD_ERR_OK) {
            $message = $this->describeUploadError($errorCode);
            throw new \Exception("Upload error {$errorCode}: {$message}");
        }

        if (($file['size'] ?? 0) <= 0) {
            throw new \Exception('Invalid attachment upload');
        }

        $maxSize = 5 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            throw new \Exception('Attachment exceeds the 5MB limit');
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || empty($imageInfo['mime'])) {
            throw new \Exception('Only image files are allowed');
        }

        $mime = $imageInfo['mime'];
        $extensionMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];

        if (!isset($extensionMap[$mime])) {
            throw new \Exception('Unsupported image format.');
        }

        $relativeDir = 'itxchatbot/' . date('Y/m');
        $targetDir = rtrim(DIR_IMAGE, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relativeDir;

        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new \Exception('Unable to create attachment directory at ' . $targetDir);
            }
        }

        if (!is_writable($targetDir)) {
            throw new \Exception('Attachment directory is not writable: ' . $targetDir);
        }

        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extensionMap[$mime];
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $moved = @move_uploaded_file($file['tmp_name'], $targetPath);
        if (!$moved) {
            $moveError = error_get_last();
            $renamed = false;
            if (is_uploaded_file($file['tmp_name'])) {
                $renamed = @rename($file['tmp_name'], $targetPath);
            }
            if (!$renamed) {
                $details = [
                    'tmp' => $file['tmp_name'] ?? 'unknown',
                    'target' => $targetPath,
                    'target_exists' => file_exists($targetPath) ? 'yes' : 'no',
                    'dir_writable' => is_writable($targetDir) ? 'yes' : 'no',
                ];
                $detailString = implode(', ', array_map(
                    static fn($k, $v) => "{$k}={$v}",
                    array_keys($details),
                    array_values($details)
                ));
                $reason = $moveError['message'] ?? 'unknown cause';
                throw new \Exception("Failed to save attachment ({$reason}). Details: {$detailString}");
            }
        }

        return $relativeDir . '/' . $filename;
    }

    private function buildAttachmentUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $base = $this->getCatalogBaseUrl();
        return $base . 'image/' . ltrim($path, '/');
    }

    private function getCatalogBaseUrl(): string
    {
        $candidates = [
            $this->config->get('config_ssl'),
            $this->config->get('config_url'),
            defined('HTTPS_SERVER') ? constant('HTTPS_SERVER') : null,
            defined('HTTP_SERVER') ? constant('HTTP_SERVER') : null
        ];

        foreach ($candidates as $candidate) {
            if (!empty($candidate)) {
                return rtrim($candidate, '/') . '/';
            }
        }

        return '/';
    }

    private function sanitizeComment(string $comment): string
    {
        $decoded = html_entity_decode($comment, ENT_QUOTES, 'UTF-8');
        $stripped = strip_tags($decoded);
        $normalized = preg_replace('/\s+/', ' ', $stripped);
        $trimmed = trim($normalized);

        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, 1000);
        }

        return substr($trimmed, 0, 1000);
    }

    private function createLanguage(string $code): \Opencart\System\Library\Language
    {
        $language = new \Opencart\System\Library\Language($code);
        $language->addPath(DIR_LANGUAGE);
        $language->addPath('extension/itxchatbot', DIR_EXTENSION . 'itxchatbot/catalog/language/');
        $language->load('default', '', $code);

        return $language;
    }

    private function getLanguageTexts(\Opencart\System\Library\Language $language, array $keys, array $defaults): array
    {
        $texts = [];

        foreach ($keys as $key) {
            $value = $language->get($key);

            if (is_string($value) && $value !== '') {
                $texts[$key] = $value;
            } else {
                $texts[$key] = $defaults[$key] ?? '';
            }
        }

        return $texts;
    }

    private function decodeQuickQueries($raw, array $default): array
    {
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        if (is_array($raw) && !empty($raw)) {
            return $raw;
        }

        return $default;
    }

    private function describeUploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE => 'Attachment exceeds the server upload_max_filesize limit',
            UPLOAD_ERR_FORM_SIZE => 'Attachment exceeds the allowed form size',
            UPLOAD_ERR_PARTIAL => 'Attachment was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No attachment was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Server is missing a temporary folder for uploads',
            UPLOAD_ERR_CANT_WRITE => 'Server failed to write the attachment to disk',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the attachment upload',
            default => 'Failed to upload attachment'
        };
    }
}
