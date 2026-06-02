<?php

namespace Opencart\Admin\Controller\Extension\Itxchatbot\Module;

class Itxchatbot extends \Opencart\System\Engine\Controller
{

    private string $extensionPath = 'extension/itxchatbot/module/itxchatbot';

    public function index(): void
    {
        $this->load->language($this->extensionPath);
        $this->getChatModel()->ensureMessageTable();
        $this->getChatModel()->ensureApiKeysTable();

        $this->document->setTitle($this->language->get('heading_title'));

        // Add CSS and JS
        $this->document->addStyle('../extension/itxchatbot/admin/view/stylesheet/itxchatbot.css');

        $data['breadcrumbs'] = [];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
        ];

        if (!isset($this->request->get['module_id'])) {
            $data['breadcrumbs'][] = [
                'text' => $this->language->get('heading_title'),
                'href' => $this->url->link($this->extensionPath, 'user_token=' . $this->session->data['user_token'])
            ];
        } else {
            $data['breadcrumbs'][] = [
                'text' => $this->language->get('heading_title'),
                'href' => $this->url->link($this->extensionPath, 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $this->request->get['module_id'])
            ];
        }

        if (!isset($this->request->get['module_id'])) {
            $data['save'] = $this->url->link($this->extensionPath . '|save', 'user_token=' . $this->session->data['user_token']);
        } else {
            $data['save'] = $this->url->link($this->extensionPath . '|save', 'user_token=' . $this->session->data['user_token'] . '&module_id=' . $this->request->get['module_id']);
        }

        $data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

        // Test API connection URL - direct to test_api.php file using HTTP_CATALOG (not admin HTTP_SERVER)
        $data['test_api'] = HTTP_CATALOG . 'extension/itxchatbot/system/library/itxchatbot/test_api.php';

        // Pass user token to template
        $data['user_token'] = $this->session->data['user_token'];

        // Only allow admin group (ID 1) to manage AI configuration
        $data['can_access_ai_config'] = ($this->user->getGroupId() === 1);

        // Get current settings
        $data['module_itxchatbot_status'] = $this->config->get('module_itxchatbot_status');
        $data['module_itxchatbot_api_provider'] = $this->config->get('module_itxchatbot_api_provider') ?: 'openai';
        $data['module_itxchatbot_api_key'] = $this->config->get('module_itxchatbot_api_key');
        $data['module_itxchatbot_cloudflare_account_id'] = $this->config->get('module_itxchatbot_cloudflare_account_id');
        $data['module_itxchatbot_ollama_server_url'] = $this->config->get('module_itxchatbot_ollama_server_url') ?: 'http://100.107.114.122:11434';
        $data['module_itxchatbot_model'] = $this->config->get('module_itxchatbot_model') ?: 'gpt-3.5-turbo';
        $data['module_itxchatbot_welcome_message'] = $this->config->get('module_itxchatbot_welcome_message') ?: 'Hello! How can I help you?';
        $data['module_itxchatbot_position'] = $this->config->get('module_itxchatbot_position') ?: 'bottom-right';
        $data['module_itxchatbot_theme'] = $this->config->get('module_itxchatbot_theme') ?: 'blue';
        $data['module_itxchatbot_icon'] = $this->config->get('module_itxchatbot_icon') ?: 'comments';

        // Default system prompt
        $default_system_prompt = 'You are a friendly AI assistant for an e-commerce website. ';
        $default_system_prompt .= 'You are helpful, conversational, and knowledgeable about online shopping, products, and customer service.' . "\n\n";
        $default_system_prompt .= 'IMPORTANT RESPONSE GUIDELINES:' . "\n";
        $default_system_prompt .= '- Respond in a natural, conversational tone' . "\n";
        $default_system_prompt .= '- DO NOT create detailed tables or product comparison charts' . "\n";
        $default_system_prompt .= '- DO NOT include example products with reference pricing' . "\n";
        $default_system_prompt .= '- DO NOT use complex markdown formatting like tables' . "\n";
        $default_system_prompt .= '- Simply mention available products in a natural way' . "\n";
        $default_system_prompt .= '- ALWAYS use the actual product information from the database context provided' . "\n";
        $default_system_prompt .= '- If asked about specific products, give brief, helpful information using the database data' . "\n";
        $default_system_prompt .= '- If a product entry contains "Product Description:", quote that description when answering about that product' . "\n";
        $default_system_prompt .= '- Always display product prices exactly as stored in the database (with original currency symbol) and DO NOT convert currencies' . "\n";
        $default_system_prompt .= '- Always respond in a friendly, customer-service oriented manner' . "\n";
        $default_system_prompt .= '- When you have database context (which includes products, categories, and store info), use that information to provide accurate answers' . "\n";
        $default_system_prompt .= '- If someone asks about products or categories, reference the specific items from the database context' . "\n";
        $default_system_prompt .= '- When asked about contact information or how to contact the store, ALWAYS use the store information from the database context (Name, Address, Telephone, Email)' . "\n";
        $default_system_prompt .= '- If store contact details are available in the context, provide them directly to help customers get in touch' . "\n\n";
        $default_system_prompt .= 'Use the provided database context to give accurate information about actual products and prices in our store, ';
        $default_system_prompt .= 'but present it conversationally without formal tables or structured layouts.';

        $data['module_itxchatbot_system_prompt'] = $this->config->get('module_itxchatbot_system_prompt') ?: $default_system_prompt;

        // AI Provider options
        $data['api_providers'] = [
            'openai' => 'OpenAI (GPT)',
            'claude' => 'Anthropic Claude',
            'gemini' => 'Google Gemini',
            'cloudflare' => 'Cloudflare Workers AI',
            'ollama' => 'Ollama'
        ];

        // Model options
        $data['models'] = [
            'openai' => [
                'gpt-5-2025-08-07' => 'GPT-5',
                'gpt-4o-2024-11-20' => 'GPT-4o',
                'gpt-4o-mini-2024-07-18' => 'GPT-4o Mini',
                'gpt-4.1-2025-04-14' => 'GPT-4.1'
            ],
            'claude' => [
                'claude-4.5-sonnet' => 'Claude 4.5 Sonnet',
                'claude-4-sonnet' => 'Claude 4 Sonnet',
                'claude-4.1-opus' => 'Claude 4.1 Opus',
                'claude-3-opus' => 'Claude 3 Opus',
                'claude-3.5-haiku' => 'Claude 3.5 Haiku'
            ],
            'gemini' => [
                'gemini-2.5-pro' => 'Gemini 2.5 Pro',
                'gemini-2.5-flash' => 'Gemini 2.5 Flash',
                'gemini-flash-latest' => 'Gemini Flash Latest'
            ],
            'cloudflare' => [
                '@cf/meta/llama-3.1-8b-instruct' => 'Llama 3.1 8B Instruct',
                '@cf/meta/llama-3.1-70b-instruct' => 'Llama 3.1 70B Instruct',
                '@cf/microsoft/phi-2' => 'Microsoft Phi-2',
                '@cf/qwen/qwen1.5-14b-chat-awq' => 'Qwen 1.5 14B Chat',
                '@cf/mistral/mistral-7b-instruct-v0.1' => 'Mistral 7B Instruct'
            ],
            'ollama' => [
                'llama3:latest' => 'Llama 3 Latest',
                'llama2:latest' => 'Llama 2 Latest'
            ]
        ];

        // Position options
        $data['positions'] = [
            'bottom-right' => $this->language->get('text_position_bottom_right'),
            'bottom-left' => $this->language->get('text_position_bottom_left'),
            'top-right' => $this->language->get('text_position_top_right'),
            'top-left' => $this->language->get('text_position_top_left')
        ];

        // Theme options
        $data['themes'] = [
            'blue' => $this->language->get('text_theme_blue'),
            'green' => $this->language->get('text_theme_green'),
            'purple' => $this->language->get('text_theme_purple'),
            'orange' => $this->language->get('text_theme_orange'),
            'red' => $this->language->get('text_theme_red'),
            'pink' => $this->language->get('text_theme_pink'),
            'cyan' => $this->language->get('text_theme_cyan'),
            'teal' => $this->language->get('text_theme_teal'),
            'indigo' => $this->language->get('text_theme_indigo'),
            'yellow' => $this->language->get('text_theme_yellow'),
            'dark' => $this->language->get('text_theme_dark')
        ];

        // Agent console configuration
        $data['tab_agent_console'] = $this->language->get('tab_agent_console');
        $data['text_agent_conversations'] = $this->language->get('text_agent_conversations');
        $data['text_agent_no_conversations'] = $this->language->get('text_agent_no_conversations');
        $data['text_agent_select_conversation'] = $this->language->get('text_agent_select_conversation');
        $data['text_agent_select_conversation_hint'] = $this->language->get('text_agent_select_conversation_hint');
        $data['text_agent_reply_placeholder'] = $this->language->get('text_agent_reply_placeholder');
        $data['text_agent_status_ready'] = $this->language->get('text_agent_status_ready');
        $data['text_agent_status_sending'] = $this->language->get('text_agent_status_sending');
        $data['text_agent_status_error'] = $this->language->get('text_agent_status_error');
        $data['text_agent_thread_prefix'] = $this->language->get('text_agent_thread_prefix');
        $data['text_agent_sender_customer'] = $this->language->get('text_agent_sender_customer');
        $data['text_agent_sender_agent'] = $this->language->get('text_agent_sender_agent');
        $data['text_agent_sender_you'] = $this->language->get('text_agent_sender_you');
        $data['text_agent_sender_bot'] = $this->language->get('text_agent_sender_bot');
        $data['text_agent_refresh'] = $this->language->get('text_agent_refresh');
        $data['text_agent_image_label'] = $this->language->get('text_agent_image_label');
        $data['text_agent_product_link_label'] = $this->language->get('text_agent_product_link_label');
        $data['text_agent_contact_prompt_question'] = $this->language->get('text_agent_contact_prompt_question');
        $data['text_agent_contact_prompt_yes'] = $this->language->get('text_agent_contact_prompt_yes');
        $data['text_agent_contact_prompt_no'] = $this->language->get('text_agent_contact_prompt_no');
        $data['text_agent_contact_prompt_note'] = $this->language->get('text_agent_contact_prompt_note');
        $data['text_agent_rating_title'] = $this->language->get('text_agent_rating_title');
        $data['text_agent_rating_none'] = $this->language->get('text_agent_rating_none');
        $data['text_agent_rating_comment'] = $this->language->get('text_agent_rating_comment');
        $data['text_agent_rating_submitted'] = $this->language->get('text_agent_rating_submitted');

        $data['agent_console_urls'] = [
            'conversations' => $this->url->link($this->extensionPath . '|getConversations', 'user_token=' . $this->session->data['user_token']),
            'messages' => $this->url->link($this->extensionPath . '|getConversationMessages', 'user_token=' . $this->session->data['user_token']),
            'send' => $this->url->link($this->extensionPath . '|sendAgentReply', 'user_token=' . $this->session->data['user_token'])
        ];
        $data['agent_console_poll_interval'] = 5000;
        $data['current_agent_id'] = (int)$this->user->getId();

        $data['user_token'] = $this->session->data['user_token'];

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view($this->extensionPath, $data));
    }

    public function save(): void
    {
        $this->load->language($this->extensionPath);

        $json = [];

        if (!$this->user->hasPermission('modify', $this->extensionPath)) {
            $json['error']['warning'] = $this->language->get('error_permission');
        }

        // Validate API key
        if (!$this->request->post['module_itxchatbot_api_key']) {
            $json['error']['api_key'] = $this->language->get('error_api_key');
        }

        // Validate welcome message
        if (!$this->request->post['module_itxchatbot_welcome_message']) {
            $json['error']['welcome_message'] = $this->language->get('error_welcome_message');
        }

        if (!$json) {
            $this->load->model('setting/setting');

            $this->model_setting_setting->editSetting('module_itxchatbot', $this->request->post);

            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function install(): void
    {
        // Add extension permissions to the current user's group
        $this->load->model('user/user_group');

        // Get current user's group ID
        $user_group_id = $this->user->getGroupId();

        // Add permissions for this extension
        $this->model_user_user_group->addPermission($user_group_id, 'access', $this->extensionPath);
        $this->model_user_user_group->addPermission($user_group_id, 'modify', $this->extensionPath);

        // Also add permissions to Administrator group (typically group ID 1)
        $this->model_user_user_group->addPermission(1, 'access', $this->extensionPath);
        $this->model_user_user_group->addPermission(1, 'modify', $this->extensionPath);

        // Create database tables for chat logs
        $this->createDatabaseTables();
    }

    public function uninstall(): void
    {
        // Optionally remove database tables and settings
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('module_itxchatbot');

        // Remove database tables
        $this->removeDatabaseTables();
    }

    public function getConversations(): void
    {
        $this->load->language($this->extensionPath);

        $json = [];

        if (!$this->user->hasPermission('access', $this->extensionPath)) {
            $json['error'] = $this->language->get('error_permission');
        } else {
            $limit = isset($this->request->get['limit']) ? (int)$this->request->get['limit'] : 50;

            try {
                $conversations = $this->getChatModel()->getConversationSummaries($limit);
                $conversations = array_map(function (array $conversation): array {
                    $conversation['attachment_url'] = $this->buildAttachmentUrl($conversation['attachment'] ?? null);
                    if (!isset($conversation['conversation_id']) && isset($conversation['session_id'])) {
                        $conversation['conversation_id'] = null;
                    }

                    $score = isset($conversation['rating_score']) ? (int)$conversation['rating_score'] : null;
                    if ($score) {
                        $conversation['rating'] = [
                            'score' => $score,
                            'comment' => $conversation['rating_comment'] ?? null,
                            'date_added' => $conversation['rating_date_added'] ?? null
                        ];
                    } else {
                        $conversation['rating'] = null;
                    }

                    unset($conversation['rating_score'], $conversation['rating_comment'], $conversation['rating_date_added']);

                    return $conversation;
                }, $conversations);

                $json['success'] = true;
                $json['conversations'] = $conversations;
            } catch (\Exception $e) {
                $json['error'] = $e->getMessage();
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function getConversationMessages(): void
    {
        $this->load->language($this->extensionPath);

        $json = [];

        if (!$this->user->hasPermission('access', $this->extensionPath)) {
            $json['error'] = $this->language->get('error_permission');
        } elseif (empty($this->request->get['session_id'])) {
            $json['error'] = 'Session ID required';
        } else {
            $session_id = $this->request->get['session_id'];
            $last_id = isset($this->request->get['last_id']) ? (int)$this->request->get['last_id'] : 0;
            $conversation_id = isset($this->request->get['conversation_id'])
                ? (int)$this->request->get['conversation_id']
                : null;

            try {
                $result = $this->getChatModel()->getConversationMessages($session_id, $last_id);

                $messages = array_map(function (array $message): array {
                    $message['attachment_url'] = $this->buildAttachmentUrl($message['attachment'] ?? null);
                    return $message;
                }, $result['messages']);

                $json['success'] = true;
                $json['messages'] = $messages;
                $json['last_id'] = $result['last_id'];

                $rating = $this->getChatModel()->getAgentRating($session_id, $conversation_id);
                if ($rating) {
                    $json['rating'] = $rating;
                }
            } catch (\Exception $e) {
                $json['error'] = $e->getMessage();
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function sendAgentReply(): void
    {
        $this->load->language($this->extensionPath);

        $json = [];

        if ($this->request->server['REQUEST_METHOD'] !== 'POST') {
            $json['error'] = 'Invalid request';
        } elseif (!$this->user->hasPermission('modify', $this->extensionPath)) {
            $json['error'] = $this->language->get('error_permission');
        } else {
            $session_id = $this->request->post['session_id'] ?? '';
            $message = trim($this->request->post['message'] ?? '');
            $attachment_path = null;

            $has_file = !empty($this->request->files['attachment']['name'] ?? null);

            if ($session_id === '') {
                $json['error'] = 'Session ID is required';
            } else {
                $conversationStatus = $this->getChatModel()->getConversationStatus($session_id);

                if ($conversationStatus === 'ended') {
                    $json['error'] = 'This conversation has been ended by the customer. You cannot send messages to ended conversations.';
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
                        $agent_id = (int)$this->user->getId();
                        $customer_id = $this->getChatModel()->getLatestCustomerId($session_id);
                        $message_type = $attachment_path !== null ? 'image' : 'text';

                        $record = $this->getChatModel()->addAgentMessage(
                            $session_id,
                            $agent_id,
                            $message,
                            $customer_id,
                            $attachment_path,
                            $message_type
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

    private function createDatabaseTables(): void
    {
        // Normalized message log for AI + live agent conversations
        $this->getChatModel()->ensureMessageTable();

        $this->ensureApiKeyTable();
    }

    private function removeDatabaseTables(): void
    {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "itxchatbot_messages`");

        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "itxchatbot_api_keys`");
    }

    private function ensureApiKeyTable(): void
    {
        $table = DB_PREFIX . 'itxchatbot_api_keys';

        $sql = "
        CREATE TABLE IF NOT EXISTS `{$table}` (
            `api_key_id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `provider` VARCHAR(50) NOT NULL DEFAULT 'openai',
            `model` VARCHAR(100) DEFAULT NULL,
            `api_key` TEXT NOT NULL,
            `priority` INT(11) NOT NULL DEFAULT 1,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `is_exhausted` TINYINT(1) NOT NULL DEFAULT 0,
            `last_error` VARCHAR(255) DEFAULT NULL,
            `last_used_at` DATETIME DEFAULT NULL,
            `date_added` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `date_modified` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`api_key_id`),
            KEY `priority` (`priority`),
            KEY `is_active` (`is_active`),
            KEY `is_exhausted` (`is_exhausted`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";

        $this->db->query($sql);
    }

    private function uploadAttachment(array $file): string
    {
        $errorCode = isset($file['error']) ? (int)$file['error'] : UPLOAD_ERR_NO_FILE;
        if ($errorCode !== UPLOAD_ERR_OK) {
            $message = $this->describeUploadError($errorCode);
            throw new \Exception("Upload error ({$errorCode}): {$message}");
        }

        if (($file['size'] ?? 0) <= 0) {
            throw new \Exception('Invalid attachment upload');
        }

        $maxSize = 5 * 1024 * 1024; // 5MB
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
            throw new \Exception('Unsupported image format');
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
                $reason = $moveError['message'] ?? 'unknown';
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
            defined('HTTPS_CATALOG') ? constant('HTTPS_CATALOG') : null,
            defined('HTTP_CATALOG') ? constant('HTTP_CATALOG') : null,
            defined('HTTPS_SERVER') ? constant('HTTPS_SERVER') : null,
            defined('HTTP_SERVER') ? constant('HTTP_SERVER') : null,
        ];


        foreach ($candidates as $candidate) {
            if (!empty($candidate)) {
                return rtrim($candidate, '/') . '/';
            }
        }

        return '/';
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

    private function getChatModel(): \Opencart\Admin\Model\Extension\Itxchatbot\Chat
    {
        static $model = null;

        if ($model === null) {
            $model_path = DIR_EXTENSION . 'itxchatbot/admin/model/extension/itxchatbot/chat.php';

            if (!is_file($model_path)) {
                throw new \Exception('Chat model not found at ' . $model_path);
            }

            require_once $model_path;

            $model = new \Opencart\Admin\Model\Extension\Itxchatbot\Chat($this->registry);
        }

        return $model;
    }
    
    /**
     * Get list of all API keys
     */
    public function getApiKeys(): void
    {
        // Bypass all OpenCart rendering
        header('Content-Type: application/json');
        
        $json = [];
        
        try {
            $query = $this->db->query("
                SELECT * FROM `" . DB_PREFIX . "itxchatbot_api_keys`
                ORDER BY `priority` ASC, `api_key_id` ASC
            ");
            
            $json['success'] = true;
            $json['api_keys'] = $query->rows;
        } catch (\Exception $e) {
            $json['success'] = false;
            $json['error'] = $e->getMessage();
        }
        
        echo json_encode($json);
        exit;
    }
    
    /**
     * Get single API key by ID
     */
    public function getApiKey(): void
    {
        header('Content-Type: application/json');
        
        $json = [];
        
        try {
            $api_key_id = (int)($this->request->get['api_key_id'] ?? 0);
            
            if ($api_key_id <= 0) {
                throw new \Exception('Invalid API key ID');
            }
            
            $query = $this->db->query("
                SELECT * FROM `" . DB_PREFIX . "itxchatbot_api_keys`
                WHERE `api_key_id` = '" . $this->db->escape($api_key_id) . "'
            ");
            
            if ($query->num_rows) {
                $json['success'] = true;
                $json['api_key'] = $query->row;
            } else {
                $json['success'] = false;
                $json['error'] = 'API key not found';
            }
        } catch (\Exception $e) {
            $json['success'] = false;
            $json['error'] = $e->getMessage();
        }
        
        echo json_encode($json);
        exit;
    }
    
    /**
     * Save (insert/update) API key
     */
    public function saveApiKey(): void
    {
        // Clear any previous output
        if (ob_get_level()) {
            ob_end_clean();
        }
        ob_start();
        
        header('Content-Type: application/json');
        
        $json = [];
        
        try {
            // Debug log
            error_log("saveApiKey called - POST data: " . print_r($this->request->post, true));
            
            $api_key_id = (int)($this->request->post['api_key_id'] ?? 0);
            $name = $this->db->escape($this->request->post['name'] ?? '');
            $provider = $this->db->escape($this->request->post['provider'] ?? '');
            $model = $this->db->escape($this->request->post['model'] ?? '');
            $api_key = $this->db->escape($this->request->post['api_key'] ?? '');
            $cloudflare_account_id = $this->db->escape($this->request->post['cloudflare_account_id'] ?? '');
            $ollama_server_url = $this->db->escape($this->request->post['ollama_server_url'] ?? 'http://localhost:11434');
            $priority = (int)($this->request->post['priority'] ?? 1);
            $is_active = isset($this->request->post['is_active']) && $this->request->post['is_active'] == '1' ? 1 : 0;
            
            error_log("Parsed values - ID: $api_key_id, Name: $name, Provider: $provider");
            
            // Validation
            if (empty($name)) {
                throw new \Exception('Name is required');
            }
            
            if (empty($provider)) {
                throw new \Exception('Provider is required');
            }
            
            if (empty($api_key)) {
                throw new \Exception('API Key is required');
            }
            
            if ($api_key_id > 0) {
                // Update
                $this->db->query("
                    UPDATE `" . DB_PREFIX . "itxchatbot_api_keys`
                    SET 
                        `name` = '" . $name . "',
                        `provider` = '" . $provider . "',
                        `model` = '" . $model . "',
                        `api_key` = '" . $api_key . "',
                        `cloudflare_account_id` = '" . $cloudflare_account_id . "',
                        `ollama_server_url` = '" . $ollama_server_url . "',
                        `priority` = " . $priority . ",
                        `is_active` = " . $is_active . ",
                        `date_modified` = NOW()
                    WHERE `api_key_id` = " . $api_key_id
                );
            } else {
                // Insert
                $this->db->query("
                    INSERT INTO `" . DB_PREFIX . "itxchatbot_api_keys`
                    SET 
                        `name` = '" . $name . "',
                        `provider` = '" . $provider . "',
                        `model` = '" . $model . "',
                        `api_key` = '" . $api_key . "',
                        `cloudflare_account_id` = '" . $cloudflare_account_id . "',
                        `ollama_server_url` = '" . $ollama_server_url . "',
                        `priority` = " . $priority . ",
                        `is_active` = " . $is_active . ",
                        `is_exhausted` = 0,
                        `date_added` = NOW(),
                        `date_modified` = NOW()
                ");
            }
            
            $json['success'] = true;
        } catch (\Exception $e) {
            $json['success'] = false;
            $json['error'] = $e->getMessage();
        }
        
        ob_end_clean();
        echo json_encode($json);
        exit;
    }
    
    /**
     * Delete API key
     */
    public function deleteApiKey(): void
    {
        header('Content-Type: application/json');
        
        $json = [];
        
        try {
            $api_key_id = (int)($this->request->post['api_key_id'] ?? 0);
            
            if ($api_key_id <= 0) {
                throw new \Exception('Invalid API key ID');
            }
            
            $this->db->query("
                DELETE FROM `" . DB_PREFIX . "itxchatbot_api_keys`
                WHERE `api_key_id` = " . (int)$api_key_id . "
            ");
            
            $json['success'] = true;
        } catch (\Exception $e) {
            $json['success'] = false;
            $json['error'] = $e->getMessage();
        }
        
        echo json_encode($json);
        exit;
    }
    
    /**
     * Reset exhausted status of API key
     */
    public function resetExhausted(): void
    {
        header('Content-Type: application/json');
        
        $json = [];
        
        try {
            $api_key_id = (int)($this->request->post['api_key_id'] ?? 0);
            
            if ($api_key_id <= 0) {
                throw new \Exception('Invalid API key ID');
            }
            
            $this->db->query("
                UPDATE `" . DB_PREFIX . "itxchatbot_api_keys`
                SET 
                    `is_exhausted` = 0,
                    `last_error` = NULL,
                    `date_modified` = NOW()
                WHERE `api_key_id` = " . (int)$api_key_id . "
            ");
            
            $json['success'] = true;
        } catch (\Exception $e) {
            $json['success'] = false;
            $json['error'] = $e->getMessage();
        }
        
        echo json_encode($json);
        exit;
    }
}
