<?php

/**
 * ITX Chatbot Direct API Endpoint
 * Direct messaging endpoint for the chatbot using AI APIs
 */

// Start output buffering to catch any unexpected output
ob_start();

// Prevent any HTML output from PHP errors
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    ob_clean();
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

// Import the buildDatabaseContext function from a separate file
try {
    require_once(__DIR__ . '/database_context.php');
} catch (\Exception $e) {
    ob_clean();
    echo json_encode(['error' => 'Failed to load database context: ' . $e->getMessage()]);
    exit;
} catch (\Error $e) {
    ob_clean();
    echo json_encode(['error' => 'Fatal error loading database context: ' . $e->getMessage()]);
    exit;
}

if (!function_exists('itxchatbot_create_messages_table')) {
    function itxchatbot_create_messages_table(\mysqli $db): void
    {
        $db->query("
            CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "itxchatbot_messages` (
                `message_id` int(11) NOT NULL AUTO_INCREMENT,
                `session_id` varchar(128) NOT NULL,
                `conversation_id` int(11) NOT NULL DEFAULT 1,
                `customer_id` int(11) DEFAULT NULL,
                `agent_id` int(11) DEFAULT NULL,
                `channel` enum('bot','agent') NOT NULL DEFAULT 'bot',
                `sender` enum('user','bot','agent') NOT NULL,
                `message_type` enum('text','image') NOT NULL DEFAULT 'text',
                `message` text NOT NULL,
                `attachment` varchar(255) DEFAULT NULL,
                `conversation_status` enum('active','ended') NOT NULL DEFAULT 'active',
                `date_added` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`message_id`),
                KEY `session_id` (`session_id`),
                KEY `conversation_id` (`conversation_id`),
                KEY `channel` (`channel`),
                KEY `agent_id` (`agent_id`),
                KEY `date_added` (`date_added`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'message_type'");
        if (!$column->num_rows) {
            $db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `message_type` enum('text','image') NOT NULL DEFAULT 'text' AFTER `sender`
            ");
        }

        $column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'attachment'");
        if (!$column->num_rows) {
            $db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `attachment` varchar(255) DEFAULT NULL AFTER `message`
            ");
        }

        $column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'conversation_id'");
        if (!$column->num_rows) {
            $db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `conversation_id` int(11) NOT NULL DEFAULT 1 AFTER `session_id`
            ");
        }

        $column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'conversation_status'");
        if (!$column->num_rows) {
            $db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `conversation_status` enum('active','ended') NOT NULL DEFAULT 'active' AFTER `attachment`
            ");
        }
    }
}

if (!function_exists('itxchatbot_store_message')) {
    function itxchatbot_resolve_conversation_id(\mysqli $db, string $session_id, ?int $preferred = null): int
    {
        if ($preferred !== null && $preferred > 0) {
            return $preferred;
        }

        $session_sql = $db->real_escape_string($session_id);
        $query = $db->query("
            SELECT conversation_id, conversation_status
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '{$session_sql}'
            ORDER BY message_id DESC
            LIMIT 1
        ");

        if ($query && $query->num_rows) {
            $row = $query->fetch_assoc();
            $conversation_id = isset($row['conversation_id']) ? (int)$row['conversation_id'] : 0;
            $status = isset($row['conversation_status']) ? strtolower((string)$row['conversation_status']) : 'active';

            if ($conversation_id <= 0) {
                $conversation_id = 1;
            }

            if ($status === 'ended') {
                return $conversation_id + 1;
            }

            return $conversation_id;
        }

        return 1;
    }

    function itxchatbot_store_message(
        \mysqli $db,
        string $session_id,
        ?int $customer_id,
        string $channel,
        string $sender,
        string $message,
        ?int $agent_id = null,
        ?string $created_at = null,
        string $message_type = 'text',
        ?string $attachment = null,
        ?int $conversation_id = null
    ): ?array {
        $created_at = $created_at ?: date('Y-m-d H:i:s');
        $conversation_id = itxchatbot_resolve_conversation_id($db, $session_id, $conversation_id);

        $session_sql = $db->real_escape_string($session_id);
        $channel_sql = $db->real_escape_string($channel);
        $sender_sql = $db->real_escape_string($sender);
        $message_sql = $db->real_escape_string($message);
        $created_sql = $db->real_escape_string($created_at);
        $message_type_sql = $db->real_escape_string($message_type);
        $attachment_sql = $attachment !== null
            ? "'" . $db->real_escape_string($attachment) . "'"
            : "NULL";
        $conversation_sql = (int)$conversation_id;

        $customer_sql = ($customer_id !== null)
            ? "'" . (int)$customer_id . "'"
            : "NULL";
        $agent_sql = ($agent_id !== null)
            ? "'" . (int)$agent_id . "'"
            : "NULL";

        $query = "
            INSERT INTO `" . DB_PREFIX . "itxchatbot_messages`
            SET
                `session_id` = '{$session_sql}',
                `conversation_id` = {$conversation_sql},
                `customer_id` = {$customer_sql},
                `agent_id` = {$agent_sql},
                `channel` = '{$channel_sql}',
                `sender` = '{$sender_sql}',
                `message_type` = '{$message_type_sql}',
                `message` = '{$message_sql}',
                `attachment` = {$attachment_sql},
                `date_added` = '{$created_sql}'
        ";

        if ($db->query($query)) {
            $insert_id = (int)$db->insert_id;

            return [
                'id' => $insert_id,
                'session_id' => $session_id,
                'conversation_id' => $conversation_id,
                'customer_id' => $customer_id !== null ? (int)$customer_id : null,
                'agent_id' => $agent_id !== null ? (int)$agent_id : null,
                'channel' => $channel,
                'sender' => $sender,
                'type' => $message_type,
                'message' => $message,
                'attachment' => $attachment,
                'date_added' => $created_at
            ];
        }

        return null;
    }
}

if (!function_exists('itxchatbot_format_message_payload')) {
    function itxchatbot_format_message_payload(array $record): array
    {
        $timestamp = $record['date_added'] ?? date('Y-m-d H:i:s');

        return [
            'id' => isset($record['id']) ? (int)$record['id'] : null,
            'session_id' => $record['session_id'] ?? null,
            'conversation_id' => isset($record['conversation_id']) ? (int)$record['conversation_id'] : null,
            'customer_id' => isset($record['customer_id']) ? $record['customer_id'] : null,
            'agent_id' => isset($record['agent_id']) ? $record['agent_id'] : null,
            'channel' => $record['channel'] ?? 'bot',
            'sender' => $record['sender'] ?? 'bot',
            'type' => $record['type'] ?? ($record['message_type'] ?? 'text'),
            'attachment' => $record['attachment'] ?? null,
            'message' => $record['message'] ?? '',
            'date_added' => $timestamp,
            'time' => date('H:i', strtotime($timestamp))
        ];
    }
}

if (!function_exists('itxchatbot_build_contact_prompt_message')) {
    function itxchatbot_build_contact_prompt_message(string $language = 'en'): string
    {
        $normalized = strtolower($language);
        $placeholderLanguage = 'en';

        if (preg_match('/^[a-z]{2}/', $normalized, $match)) {
            $placeholderLanguage = $match[0];
        }

        if (strpos($normalized, 'vi') === 0) {
            $text = "Xin lỗi, tôi chưa có thông tin phù hợp cho câu hỏi này. Bạn có muốn nói chuyện với nhân viên hỗ trợ không?";
        } else {
            $text = "I'm sorry, I don't have enough information to answer that. Would you like to talk with a live agent?";
        }

        return $text . "\n[[itx_contact_prompt|" . $placeholderLanguage . "]]";
    }
}

if (!function_exists('itxchatbot_collect_contact_tokens')) {
    function itxchatbot_collect_contact_tokens(array $contextEntries): array
    {
        $contacts = [];
        foreach ($contextEntries as $line) {
            if (!is_string($line) || $line === '') {
                continue;
            }

            if (!preg_match('/\[\[itx_contact_info\|(name|address|telephone|email)\|([A-Za-z0-9+\/=]+)\]\]/i', $line, $matches)) {
                continue;
            }

            $type = strtolower($matches[1]);
            if (isset($contacts[$type])) {
                continue;
            }

            $decoded = base64_decode($matches[2], true);
            $contacts[$type] = [
                'token' => $matches[0],
                'value' => $decoded !== false ? trim($decoded) : '',
            ];
        }

        return $contacts;
    }
}

if (!function_exists('itxchatbot_translate_contact_tokens')) {
    function itxchatbot_translate_contact_tokens($subject, array $contactTokens, string $direction)
    {
        if (empty($contactTokens)) {
            return $subject;
        }

        $direction = strtolower($direction);
        if ($direction !== 'decode' && $direction !== 'encode') {
            return $subject;
        }

        $pairs = [];
        foreach ($contactTokens as $info) {
            $token = isset($info['token']) ? trim($info['token']) : '';
            $value = isset($info['value']) ? trim($info['value']) : '';
            if ($token === '' || $value === '') {
                continue;
            }

            if ($direction === 'decode') {
                $pairs[] = ['search' => $token, 'replace' => $value];
            } else {
                $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                $pairs[] = ['search' => $value, 'replace' => $token, 'length' => $length];
            }
        }

        if (empty($pairs)) {
            return $subject;
        }

        if ($direction === 'encode') {
            usort($pairs, static function ($a, $b) {
                $lenA = $a['length'] ?? 0;
                $lenB = $b['length'] ?? 0;
                if ($lenA === $lenB) {
                    return 0;
                }
                return ($lenA < $lenB) ? 1 : -1;
            });
        }

        $replaceInString = static function ($text) use ($pairs) {
            if (!is_string($text) || $text === '') {
                return $text;
            }

            foreach ($pairs as $pair) {
                $text = str_replace($pair['search'], $pair['replace'], $text);
            }

            return $text;
        };

        if (is_array($subject)) {
            foreach ($subject as $index => $value) {
                $subject[$index] = $replaceInString($value);
            }
            return $subject;
        }

        return $replaceInString($subject);
    }
}

if (!function_exists('itxchatbot_register_product_links')) {
    function itxchatbot_register_product_links(\mysqli $db, string $message): string
    {
        if ($message === '') {
            return $message;
        }

        // Debug logging
        error_log("=== injectProductLinks START ===");
        error_log("Original message: " . substr($message, 0, 200));

        if (strpos($message, '[[itx_product_link|') !== false) {
            // Still dedupe repeated tokens later
            error_log("Message already contains product links");
        }

        $delimiterPattern = "/(\r\n|\n|\r)/";
        $segments = preg_split($delimiterPattern, $message, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (!$segments) {
            $segments = [$message];
        }

        $lookupCache = [];
        $linkedProductIds = [];
        $linkedNames = [];
        static $allProductsCache = null;

        $fetchProduct = static function (\mysqli $db, string $name) use (&$lookupCache) {
            $key = function_exists('mb_strtolower')
                ? mb_strtolower($name, 'UTF-8')
                : strtolower($name);

            if (array_key_exists($key, $lookupCache)) {
                return $lookupCache[$key];
            }

            $trimmed = trim($name);
            if ($trimmed === '') {
                $lookupCache[$key] = null;
                return null;
            }

            $escaped = $db->real_escape_string($trimmed);
            $sql = "
                SELECT p.product_id, pd.name
                FROM " . DB_PREFIX . "product p
                JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
                WHERE p.status = 1
                  AND pd.name COLLATE utf8mb4_unicode_ci = '{$escaped}'
                LIMIT 1
            ";

            $result = $db->query($sql);
            $product = null;
            if ($result && $row = $result->fetch_assoc()) {
                $product = [
                    'product_id' => (int)$row['product_id'],
                    'name' => $row['name'],
                ];
                $result->free();
            } elseif ($result) {
                $result->free();
            }

            $lookupCache[$key] = $product;
            return $product;
        };

        $fetchAllProducts = static function (\mysqli $db) use (&$allProductsCache) {
            if (is_array($allProductsCache)) {
                return $allProductsCache;
            }

            $allProductsCache = [];

            $sql = "
                SELECT p.product_id, pd.name
                FROM " . DB_PREFIX . "product p
                JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
                WHERE p.status = 1
            ";

            $result = $db->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $trimmed = trim($row['name'] ?? '');
                    if ($trimmed === '') {
                        continue;
                    }
                    $allProductsCache[] = [
                        'product_id' => (int)$row['product_id'],
                        'name' => $row['name'],
                    ];
                }
                $result->free();
            }

            if (!empty($allProductsCache)) {
                usort($allProductsCache, static function ($a, $b) {
                    $getLength = static function ($value) {
                        $text = $value['name'] ?? '';
                        if ($text === '') {
                            return 0;
                        }
                        return function_exists('mb_strlen')
                            ? mb_strlen($text, 'UTF-8')
                            : strlen($text);
                    };

                    return $getLength($b) <=> $getLength($a);
                });
            }

            return $allProductsCache;
        };

        $buildToken = static function (int $productId, string $label): string {
            // Build a relative link so it always points to the current storefront, even behind proxies/domains.
            $baseUrl = defined('HTTP_CATALOG') ? HTTP_CATALOG : (defined('HTTP_SERVER') ? HTTP_SERVER : '');
            $basePath = '/';

            if ($baseUrl !== '') {
                $parsed = parse_url($baseUrl);
                if (!empty($parsed['path'])) {
                    $basePath = rtrim($parsed['path'], '/') . '/';
                }
            } elseif (isset($_SERVER['HTTP_HOST'])) {
                // Fallback: infer path from current host if available
                $basePath = '/';
            }

            $relativePath = 'index.php?route=product/product&product_id=' . $productId;
            $link = rtrim($basePath, '/') . '/' . ltrim($relativePath, '/');

            $encodedUrl = base64_encode($link);
            $encodedLabel = base64_encode($label);
            return '[[itx_product_link|' . $encodedUrl . '|' . $encodedLabel . ']]';
        };

        $stripTokensToPlain = static function (string $text) {
            // Convert existing product tokens to plain labels so re-linking can happen cleanly
            return preg_replace_callback(
                '/\\[\\[itx_product_link\\|([A-Za-z0-9+\\/=]+)\\|([A-Za-z0-9+\\/=]+)\\]\\]/',
                static function (array $match) {
                    $label = base64_decode($match[2], true);
                    return $label !== false ? $label : '';
                },
                $text
            );
        };

        $normalizeName = static function (string $value): string {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return '';
            }

            $collapsed = preg_replace('/\s+/u', ' ', $trimmed);
            if (!is_string($collapsed) || $collapsed === '') {
                $collapsed = $trimmed;
            }

            return function_exists('mb_strtolower')
                ? mb_strtolower($collapsed, 'UTF-8')
                : strtolower($collapsed);
        };

        $buildNamePattern = static function (string $name): string {
            $escaped = preg_quote($name, '/');
            return '/(?<![\p{L}\p{N}])' . $escaped . '(?![\p{L}\p{N}])/u';
        };

        $linePatterns = [
            '/^(?P<prefix>[\-\*\d\)\.\s]*)(?P<name>[^\n<]+?)(?=\s*\(Model:\s*)/u',
            '/^(?P<prefix>[\-\*\d\)\.\s]*)(?P<name>[^\n<]+?)(?=\s*\-\s*Price:\s*)/u',
            '/^Product:\s*(?P<name>[^\n<]+?)(?=\s*\(Model:\s*)/u',
            '/^(?:[^:\n]+:\s*)(?P<name>[^\n<]+?)(?=\s*\(Model:\s*)/u',
            '/^(?P<prefix>[\-\*\d\)\.\s]*)(?P<name>[^\n<]+?)(?=\s*v\S*\s+gi[áa])/iu',
            '/^(?P<prefix>[\-\*\d\)\.\s]*)(?P<name>[^\n<]+?)(?=\s*with\s+price)/iu',
            '/^(?P<prefix>[\-\*\d\)\.\s]*)(?P<name>[^\n<]+?)(?=\s*[\-:,]\s*price)/iu',
        ];

        for ($i = 0; $i < count($segments); $i += 2) {
            $line = $segments[$i];

            if ($line === '' || strpos($line, '<a ') !== false) {
                continue;
            }

            // Strip any existing tokens in this line so we can re-link consistently and avoid missing links
            if (strpos($line, '[[itx_product_link|') !== false) {
                $line = $stripTokensToPlain($line);
            }

            $matched = false;
            foreach ($linePatterns as $pattern) {
                if (!preg_match_all($pattern, $line, $matches, PREG_SET_ORDER)) {
                    continue;
                }

                foreach ($matches as $match) {
                    $name = isset($match['name']) ? trim($match['name']) : '';
                    if ($name === '') {
                        continue;
                    }

                    $product = $fetchProduct($db, $name);
                    if (!$product) {
                        continue;
                    }

                    if (isset($linkedProductIds[$product['product_id']])) {
                        continue;
                    }

                    $normalizedProductName = $normalizeName($product['name']);
                    if ($normalizedProductName !== '' && isset($linkedNames[$normalizedProductName])) {
                        continue;
                    }

                    $token = $buildToken($product['product_id'], $product['name']);
                    $escapedName = $buildNamePattern($name);
                    $before = $line;
                    $line = preg_replace($escapedName, $token, $line, 1);
                    if ($line !== $before) {
                        $linkedProductIds[$product['product_id']] = true;
                        if ($normalizedProductName !== '') {
                            $linkedNames[$normalizedProductName] = true;
                        }
                        $matched = true;
                    }
                }
            }

            if ($matched) {
                $segments[$i] = $line;
                continue;
            }

            $looksLikeProductRow = preg_match(
                '/(price|gi[aá]|tồn kho|ton kho|stock|model|sku|quantity|\\$|€|£|¥|₫|vnd|eur|usd)/iu',
                $line
            );
            if (!$looksLikeProductRow) {
                continue;
            }

            $allProducts = $fetchAllProducts($db);
            foreach ($allProducts as $product) {
                $name = $product['name'];
                if ($name === '') {
                    continue;
                }

                if (isset($linkedProductIds[$product['product_id']])) {
                    continue;
                }

                $normalizedProductName = $normalizeName($name);
                if ($normalizedProductName !== '' && isset($linkedNames[$normalizedProductName])) {
                    continue;
                }

                $position = false;
                if (function_exists('mb_stripos')) {
                    $position = mb_stripos($line, $name, 0, 'UTF-8');
                } else {
                    $position = stripos($line, $name);
                }

                if ($position === false) {
                    continue;
                }

                if (strpos($line, '[[itx_product_link|') !== false && strpos($line, $name) === false) {
                    continue;
                }

                $token = $buildToken($product['product_id'], $name);
                $escapedName = $buildNamePattern($name);
                $before = $line;
                $line = preg_replace($escapedName, $token, $line, 1);
                if ($line !== $before) {
                    $linkedProductIds[$product['product_id']] = true;
                    if ($normalizedProductName !== '') {
                        $linkedNames[$normalizedProductName] = true;
                    }
                    $matched = true;
                }
            }

            if ($matched) {
                $segments[$i] = $line;
            }
        }

        $joined = implode('', $segments);

        // Dedupe repeated / overlapping product link tokens: keep the first, later ones fall back to plain text
        $seenTokens = [];
        $seenLabels = [];
        $joined = preg_replace_callback(
            '/\\[\\[itx_product_link\\|([A-Za-z0-9+\\/=]+)\\|([A-Za-z0-9+\\/=]+)\\]\\]/',
            static function (array $match) use (&$seenTokens, &$seenLabels) {
                $label = base64_decode($match[2], true);
                if ($label === false || $label === '') {
                    return '';
                }

                $normalizedLabel = preg_replace('/\\s+/u', ' ', trim($label));
                $normalizedLabel = function_exists('mb_strtolower')
                    ? mb_strtolower((string)$normalizedLabel, 'UTF-8')
                    : strtolower((string)$normalizedLabel);

                foreach ($seenLabels as $seenLabel) {
                    if ($seenLabel === '') {
                        continue;
                    }
                    // If this label duplicates or overlaps a previously linked label, avoid linking again
                    if ($normalizedLabel === $seenLabel || str_contains($seenLabel, $normalizedLabel) || str_contains($normalizedLabel, $seenLabel)) {
                        return $label;
                    }
                }

                $tokenKey = $match[1] . '|' . $match[2];
                if (isset($seenTokens[$tokenKey])) {
                    return $label;
                }
                $seenTokens[$tokenKey] = true;
                if ($normalizedLabel !== '') {
                    $seenLabels[] = $normalizedLabel;
                }
                return $match[0];
            },
            $joined
        );

        error_log("=== injectProductLinks END ===");
        error_log("Final message: " . substr($joined, 0, 200));
        error_log("Linked products count: " . count($linkedProductIds));

        return $joined;
    }
}

if (!function_exists('itxchatbot_register_coupon_codes')) {
    function itxchatbot_register_coupon_codes(\mysqli $db, string $message): string
    {
        if ($message === '' || strpos($message, '[[itx_coupon_code|') !== false) {
            return $message;
        }

        static $couponCache = null;

        $fetchCoupons = static function (\mysqli $db) use (&$couponCache) {
            if (is_array($couponCache)) {
                return $couponCache;
            }

            $couponCache = [];

            $sql = "
                SELECT code
                FROM " . DB_PREFIX . "coupon
                WHERE status = 1
            ";

            $result = $db->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $code = isset($row['code']) ? trim($row['code']) : '';
                    if ($code === '') {
                        continue;
                    }
                    $couponCache[] = $code;
                }
                $result->free();
            }

            return $couponCache;
        };

        $codes = $fetchCoupons($db);
        if (empty($codes)) {
            return $message;
        }

        $linked = [];

        foreach ($codes as $code) {
            $normalized = function_exists('mb_strtolower')
                ? mb_strtolower($code, 'UTF-8')
                : strtolower($code);

            if ($normalized === '' || isset($linked[$normalized])) {
                continue;
            }

            $pattern = '/' . preg_quote($code, '/') . '/iu';
            $token = '[[itx_coupon_code|' . base64_encode($code) . ']]';
            $replaced = preg_replace($pattern, $token, $message, 1, $count);

            if ($count > 0) {
                $message = $replaced;
                $linked[$normalized] = true;
            }
        }

        return $message;
    }
}

if (!function_exists('itxchatbot_get_session_token')) {
    function itxchatbot_get_session_token(): string
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $possible = [];

        if (function_exists('session_name')) {
            $possible[] = session_name();
        }

        $possible[] = 'OCSESSID';
        $possible[] = 'PHPSESSID';

        foreach ($possible as $name) {
            if (!is_string($name) || $name === '') {
                continue;
            }
            if (isset($_COOKIE[$name]) && is_string($_COOKIE[$name]) && $_COOKIE[$name] !== '') {
                $cached = $_COOKIE[$name];
                return $cached;
            }
        }

        $cached = '';
        return $cached;
    }
}

if (!function_exists('itxchatbot_get_default_language_id')) {
    function itxchatbot_get_default_language_id(\mysqli $db): int
    {
        static $languageId = null;

        if ($languageId !== null) {
            return $languageId;
        }

        $sql = "
            SELECT `value`
            FROM `" . DB_PREFIX . "setting`
            WHERE `store_id` = 0
              AND `code` = 'config'
              AND `key` = 'config_language_id'
            LIMIT 1
        ";

        $result = $db->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            $languageId = (int)$row['value'];
            $result->free();
        } elseif ($result) {
            $result->free();
        }

        if (!$languageId) {
            $languageId = 1;
        }

        return $languageId;
    }
}

if (!function_exists('itxchatbot_detect_add_to_cart_intent')) {
    function itxchatbot_detect_add_to_cart_intent(string $message): bool
    {
        if (!is_string($message) || trim($message) === '') {
            return false;
        }

        $lower = function_exists('mb_strtolower') ? mb_strtolower($message, 'UTF-8') : strtolower($message);
        $normalized = function_exists('itxchatbot_normalize_text') ? itxchatbot_normalize_text($message) : preg_replace('/\s+/', ' ', strtolower($message));
        $hasResearchHints = (bool)preg_match(
            '/(dưới|duoi|under|less than|tầm|tam|khoảng|khoang|range|budget|bao nhiêu|bao nhieu|nào|nao|gợi ý|goi y|recommend|suggest|giá trị|gia tri|trở xuống|<=|<)/iu',
            $lower
        );

        $checksData = require(__DIR__ . '/helpers/text_utils_map.php');
        $checks = $checksData['cart_intents'] ?? [];

        foreach ($checks as $phrase) {
            if (strpos($lower, $phrase) !== false) {
                return true;
            }
        }

        if (preg_match('/thêm\s+.*\s+vào\s+giỏ/u', $lower)) {
            return true;
        }

        if (preg_match('/bỏ\s+.*\s+vào\s+giỏ/u', $lower)) {
            return true;
        }

        if (preg_match('/đặt\s+.*\s+vào\s+giỏ/u', $lower)) {
            return true;
        }

        if (preg_match('/\bmua\s+[a-z0-9\s]+/iu', $lower)) {
            if ($hasResearchHints) {
                return false;
            }
            return true;
        }

        if (preg_match('/add\s+.*\s+to\s+cart/u', $lower)) {
            return true;
        }

        $normalizedChecks = ['them vao gio', 'them vao gio hang', 'vao gio hang', 'bo vao gio', 'add cart', 'add to cart', 'put to cart'];

        foreach ($normalizedChecks as $phrase) {
            if ($normalized !== '' && strpos($normalized, $phrase) !== false) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('itxchatbot_extract_requested_quantity')) {
    function itxchatbot_extract_requested_quantity(string $message): int
    {
        if (!is_string($message) || $message === '') {
            return 1;
        }

        if (preg_match('/(\d+)\s*(chiếc|chiec|cai|cái|máy|may|bộ|bo|item|items|products?)/iu', $message, $match)) {
            $quantity = (int)$match[1];
            return $quantity > 0 ? $quantity : 1;
        }

        if (preg_match('/\b(\d{1,3})\b/', $message, $match)) {
            $quantity = (int)$match[1];
            return $quantity > 0 ? $quantity : 1;
        }

        return 1;
    }
}

if (!function_exists('itxchatbot_resolve_product_for_message')) {
    function itxchatbot_resolve_product_for_message(\mysqli $db, string $message, int $languageId): ?array
    {
        if (!is_string($message) || trim($message) === '') {
            return null;
        }

        $keywords = function_exists('itxchatbot_extract_keywords')
            ? itxchatbot_extract_keywords($message)
            : [];

        $exclusions = ['them', 'vao', 'gio', 'hang', 'cart', 'please', 'add', 'put', 'request', 'bo', 'dua', 'cho', 'vao', 'giup'];
        $filtered = [];

        foreach ($keywords as $keyword) {
            if (in_array($keyword, $exclusions, true)) {
                continue;
            }
            if (function_exists('mb_strlen')) {
                if (mb_strlen($keyword, 'UTF-8') < 2) {
                    continue;
                }
            } elseif (strlen($keyword) < 2) {
                continue;
            }
            $filtered[] = $keyword;
        }

        if (empty($filtered)) {
            $normalized = function_exists('itxchatbot_keyword_ascii')
                ? itxchatbot_keyword_ascii($message)
                : strtolower(preg_replace('/\s+/', ' ', $message));
            if ($normalized !== '') {
                $parts = array_filter(explode(' ', $normalized));
                foreach ($parts as $part) {
                    if (in_array($part, $exclusions, true)) {
                        continue;
                    }
                    if (strlen($part) < 2) {
                        continue;
                    }
                    $filtered[] = $part;
                }
            }
        }

        $filtered = array_slice(array_unique($filtered), 0, 6);

        if (empty($filtered)) {
            return null;
        }

        $conditions = [];
        foreach ($filtered as $term) {
            $escaped = $db->real_escape_string($term);
            $conditions[] = "(pd.name LIKE '%{$escaped}%' OR p.model LIKE '%{$escaped}%')";
        }

        $languageId = $languageId > 0 ? $languageId : 1;
        $sql = "
            SELECT p.product_id, pd.name, p.quantity
            FROM `" . DB_PREFIX . "product` p
            INNER JOIN `" . DB_PREFIX . "product_description` pd ON p.product_id = pd.product_id
            WHERE p.status = 1
              AND pd.language_id = {$languageId}
              AND (" . implode(' OR ', $conditions) . ")
            ORDER BY p.sort_order ASC, pd.name ASC
            LIMIT 10
        ";

        $result = $db->query($sql);

        if (!$result || !$result->num_rows) {
            if ($result) {
                $result->free();
            }
            return null;
        }

        $normalizedMessage = function_exists('itxchatbot_normalize_text')
            ? itxchatbot_normalize_text($message)
            : strtolower(preg_replace('/\s+/', ' ', $message));

        $bestMatch = null;
        $bestScore = 0.0;

        while ($row = $result->fetch_assoc()) {
            $compareName = function_exists('itxchatbot_normalize_text')
                ? itxchatbot_normalize_text($row['name'])
                : strtolower($row['name']);

            if ($compareName === '') {
                continue;
            }

            $score = 0.0;

            if ($normalizedMessage !== '' && strpos($normalizedMessage, $compareName) !== false) {
                $score = 1.5;
            } else {
                $nameTokens = array_filter(explode(' ', $compareName));
                $matchedTokens = 0;
                foreach ($nameTokens as $token) {
                    if (strlen($token) < 2) {
                        continue;
                    }
                    if (strpos($normalizedMessage, $token) !== false) {
                        $matchedTokens++;
                    }
                }

                if ($matchedTokens === 0) {
                    continue;
                }

                $score = $matchedTokens / max(count($nameTokens), 1);
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = [
                    'product_id' => (int)$row['product_id'],
                    'name' => $row['name'],
                    'quantity' => (int)$row['quantity']
                ];
            }
        }

        $result->free();

        if ($bestMatch === null) {
            return null;
        }

        if ($bestScore < 0.4) {
            return null;
        }

        return $bestMatch;
    }
}

if (!function_exists('itxchatbot_add_product_to_cart')) {
    function itxchatbot_add_product_to_cart(
        \mysqli $db,
        int $productId,
        int $quantity,
        string $sessionToken,
        int $customerId = 0,
        int $storeId = 0
    ): bool {
        if ($sessionToken === '' || $productId <= 0 || $quantity <= 0) {
            return false;
        }

        $optionJson = $db->real_escape_string(json_encode([]));
        $overrideJson = $db->real_escape_string(json_encode([]));
        $sessionSql = $db->real_escape_string($sessionToken);
        $productId = (int)$productId;
        $quantity = (int)$quantity;
        $customerId = max(0, (int)$customerId);
        $storeId = max(0, (int)$storeId);

        $checkSql = "
            SELECT `cart_id`
            FROM `" . DB_PREFIX . "cart`
            WHERE `store_id` = {$storeId}
              AND `customer_id` = {$customerId}
              AND `session_id` = '{$sessionSql}'
              AND `product_id` = {$productId}
              AND `subscription_plan_id` = 0
              AND `option` = '{$optionJson}'
            LIMIT 1
        ";

        $existing = $db->query($checkSql);

        if ($existing && $existing->num_rows > 0) {
            $row = $existing->fetch_assoc();
            $cartId = (int)$row['cart_id'];
            $existing->free();

            $updateSql = "
                UPDATE `" . DB_PREFIX . "cart`
                SET `quantity` = `quantity` + {$quantity},
                    `date_added` = NOW()
                WHERE `cart_id` = {$cartId}
            ";

            return (bool)$db->query($updateSql);
        }

        if ($existing) {
            $existing->free();
        }

        $insertSql = "
            INSERT INTO `" . DB_PREFIX . "cart`
            SET
                `store_id` = {$storeId},
                `customer_id` = {$customerId},
                `session_id` = '{$sessionSql}',
                `product_id` = {$productId},
                `subscription_plan_id` = 0,
                `option` = '{$optionJson}',
                `quantity` = {$quantity},
                `override` = '{$overrideJson}',
                `date_added` = NOW()
        ";

        return (bool)$db->query($insertSql);
    }
}

if (!function_exists('itxchatbot_handle_cart_addition')) {
    function itxchatbot_handle_cart_addition(
        \mysqli $db,
        string $message,
        ?int $customerId
    ): ?array {
        if (!itxchatbot_detect_add_to_cart_intent($message)) {
            return null;
        }

        $languageCode = function_exists('itxchatbot_detect_language')
            ? itxchatbot_detect_language($message)
            : 'vi';

        $sessionToken = itxchatbot_get_session_token();
        if ($sessionToken === '') {
            $response = $languageCode === 'en'
                ? 'I could not access your shopping session, so I cannot add items to the cart right now. Please make sure you are chatting from the store website.'
                : 'Tôi không thể truy cập phiên mua sắm của bạn, vì vậy tôi không thể thêm sản phẩm vào giỏ hàng ngay bây giờ. Vui lòng đảm bảo bạn đang trò chuyện từ trang web cửa hàng.';

            return [
                'handled' => true,
                'status' => 'session_missing',
                'quantity' => 0,
                'response' => $response,
            ];
        }

        $languageId = itxchatbot_get_default_language_id($db);
        $product = itxchatbot_resolve_product_for_message($db, $message, $languageId);

        if (!$product) {
            $response = $languageCode === 'en'
                ? "Sorry, I couldn't identify the product you want to add. Could you specify the exact product name?"
                : 'Xin lỗi, tôi không thể xác định sản phẩm bạn muốn thêm. Bạn có thể chỉ định tên sản phẩm chính xác được không?';

            return [
                'handled' => true,
                'status' => 'product_not_found',
                'quantity' => 0,
                'response' => $response,
            ];
        }

        $quantityRequested = itxchatbot_extract_requested_quantity($message);
        $quantityAvailable = (int)$product['quantity'];

        if ($quantityAvailable <= 0) {
            $response = $languageCode === 'en'
                ? "Unfortunately, {$product['name']} is currently out of stock, so I can\u2019t add it to your cart."
                : "Rất tiếc, {$product['name']} hiện đã hết hàng, vì vậy tôi không thể thêm nó vào giỏ hàng của bạn.";

            return [
                'handled' => true,
                'status' => 'out_of_stock',
                'quantity' => 0,
                'product' => $product,
                'response' => $response,
            ];
        }

        $quantityToAdd = $quantityRequested;
        $note = '';

        if ($quantityRequested > $quantityAvailable) {
            $quantityToAdd = $quantityAvailable;
            $note = $languageCode === 'en'
                ? "I've added the available stock ({$quantityAvailable}) instead."
                : "Tôi đã thêm số lượng hàng có sẵn ({$quantityAvailable}) thay vào đó.";
        }

        $added = itxchatbot_add_product_to_cart(
            $db,
            (int)$product['product_id'],
            $quantityToAdd,
            $sessionToken,
            $customerId ?? 0,
            0
        );

        if (!$added) {
            $response = $languageCode === 'en'
                ? 'I ran into a technical issue while adding the item to your cart. Please try again in a moment.'
                : 'Tôi đã gặp sự cố kỹ thuật khi thêm sản phẩm vào giỏ hàng của bạn. Vui lòng thử lại sau một lúc.';

            return [
                'handled' => true,
                'status' => 'add_failed',
                'quantity' => 0,
                'product' => $product,
                'response' => $response,
            ];
        }

        $quantityText = $quantityToAdd > 1
            ? "{$quantityToAdd} x {$product['name']}"
            : $product['name'];

        $noteText = $note !== '' ? ' ' . $note : '';
        $response = $languageCode === 'en'
            ? "Done! I've added {$quantityText} to your cart." . $noteText
            : "Xong rồi! Tôi đã thêm {$quantityText} vào giỏ hàng cho bạn." . $noteText;

        return [
            'handled' => true,
            'status' => 'added',
            'quantity' => $quantityToAdd,
            'product' => $product,
            'response' => $response,
        ];
    }
}

if (!function_exists('itxchatbot_table_exists')) {
    function itxchatbot_table_exists(\mysqli $db, string $table): bool
    {
        $table = trim($table);

        if ($table === '') {
            return false;
        }

        $schema = defined('DB_DATABASE') ? DB_DATABASE : '';

        if ($schema === '') {
            $result = $db->query('SELECT DATABASE() AS db');
            if ($result && $row = $result->fetch_assoc()) {
                $schema = (string)($row['db'] ?? '');
            }
            if ($result) {
                $result->free();
            }
        }

        if ($schema === '') {
            return false;
        }

        $schemaEscaped = $db->real_escape_string($schema);
        $tableEscaped = $db->real_escape_string($table);

        $sql = "
            SELECT 1
            FROM information_schema.tables
            WHERE table_schema = '{$schemaEscaped}'
              AND table_name = '{$tableEscaped}'
            LIMIT 1
        ";

        $result = $db->query($sql);
        $exists = $result && $result->num_rows > 0;

        if ($result) {
            $result->free();
        }

        return $exists;
    }
}

if (!function_exists('itxchatbot_fetch_rotating_keys')) {
    function itxchatbot_fetch_rotating_keys(\mysqli $db, string $table, ?string $provider = null): array
    {
        $table = trim($table);

        if ($table === '') {
            return [];
        }

        // CHANGED: Fetch ALL providers to support cross-provider rotation
        // No longer filter by provider - system will try all available keys
        // Include provider-specific fields (cloudflare_account_id, ollama_server_url)
        $sql = "
            SELECT `api_key_id`, `name`, `provider`, `model`, `api_key`,
                   `cloudflare_account_id`, `ollama_server_url`
            FROM `{$table}`
            WHERE `is_active` = 1
              AND `is_exhausted` = 0
            ORDER BY `priority` ASC, `api_key_id` ASC
        ";

        $result = $db->query($sql);

        if (!$result) {
            return [];
        }

        $keys = [];
        while ($row = $result->fetch_assoc()) {
            $keys[] = $row;
        }

        $result->free();

        return $keys;
    }
}

if (!function_exists('itxchatbot_update_api_key_usage')) {
    function itxchatbot_update_api_key_usage(\mysqli $db, string $table, int $apiKeyId, ?string $errorMessage = null): void
    {
        $table = trim($table);
        $apiKeyId = (int)$apiKeyId;

        if ($table === '' || $apiKeyId <= 0) {
            return;
        }

        $errorSql = $errorMessage !== null && $errorMessage !== ''
            ? "'" . $db->real_escape_string($errorMessage) . "'"
            : "NULL";

        $sql = "
            UPDATE `{$table}`
            SET `last_used_at` = NOW(),
                `last_error` = {$errorSql},
                `is_exhausted` = 0
            WHERE `api_key_id` = {$apiKeyId}
            LIMIT 1
        ";

        $db->query($sql);
    }
}

if (!function_exists('itxchatbot_note_api_key_error')) {
    function itxchatbot_note_api_key_error(\mysqli $db, string $table, int $apiKeyId, string $errorMessage): void
    {
        $table = trim($table);
        $apiKeyId = (int)$apiKeyId;

        if ($table === '' || $apiKeyId <= 0) {
            return;
        }

        $errorSql = "'" . $db->real_escape_string($errorMessage) . "'";

        $sql = "
            UPDATE `{$table}`
            SET `last_error` = {$errorSql},
                `last_used_at` = NOW()
            WHERE `api_key_id` = {$apiKeyId}
            LIMIT 1
        ";

        $db->query($sql);
    }
}

if (!function_exists('itxchatbot_mark_api_key_exhausted')) {
    function itxchatbot_mark_api_key_exhausted(\mysqli $db, string $table, int $apiKeyId, string $errorMessage): void
    {
        $table = trim($table);
        $apiKeyId = (int)$apiKeyId;

        if ($table === '' || $apiKeyId <= 0) {
            return;
        }

        $errorSql = "'" . $db->real_escape_string($errorMessage) . "'";

        $sql = "
            UPDATE `{$table}`
            SET `is_exhausted` = 1,
                `last_error` = {$errorSql},
                `last_used_at` = NOW()
            WHERE `api_key_id` = {$apiKeyId}
            LIMIT 1
        ";

        $db->query($sql);
    }
}

if (!function_exists('itxchatbot_is_quota_error')) {
    function itxchatbot_is_quota_error(\Throwable $exception): bool
    {
        $code = (int)$exception->getCode();

        if ($code === 429) {
            return true;
        }

        $message = strtolower($exception->getMessage());
        $keywords = [
            'insufficient_quota',
            'exceeded your current quota',
            'rate_limit',
            'quota',
            'too many requests',
            'limit',
            'exhausted',
        ];

        foreach ($keywords as $keyword) {
            if ($keyword !== '' && strpos($message, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }
}

try {
    // Get POST data
    $message = $_POST['message'] ?? '';
    $session_id = $_POST['session_id'] ?? '';
    $customer_raw = $_POST['customer_id'] ?? null;
    $customer_id = is_numeric($customer_raw) ? (int)$customer_raw : null;
    $user_message_record = null;
    $bot_message_record = null;

    // Basic validation
    if (empty($message)) {
        ob_clean();
        echo json_encode(['error' => 'Message cannot be empty']);
        exit;
    }

    if (empty($session_id)) {
        ob_clean();
        echo json_encode(['error' => 'Session ID is required']);
        exit;
    }

    $db = null;

    // Define fallback system prompt
    $system_prompt_fallback =
        'You are a friendly AI assistant for an e-commerce website. ' .
        'You are helpful, conversational, and knowledgeable about online shopping, products, and customer service.' . "\n\n" .
        'IMPORTANT RESPONSE GUIDELINES:' . "\n" .
        '- Respond in a natural, conversational tone' . "\n" .
        '- Present information in natural prose or simple bullet points (no tables needed)' . "\n" .
        '- When customers ask for comparisons, clearly compare the products using concise bullet points or short paragraphs' . "\n" .
        '- DO NOT include example products with reference pricing' . "\n" .
        '- DO NOT use complex markdown formatting like tables' . "\n" .
        '- Simply mention available products in a natural way' . "\n" .
        '- If the database context contains a "PRODUCT COMPARISON" section, rely on it to highlight similarities and differences' . "\n" .
        '- ONLY mention products, models, specifications, or prices that appear explicitly in the database context' . "\n" .
        '- If a requested product is not present in the database context, state that it is currently unavailable and do not invent or guess alternatives' . "\n" .
        '- When listing products, always repeat their names and prices exactly as shown in the context (without currency conversion)' . "\n" .
        '- ALWAYS use the actual product information from the database context provided' . "\n" .
        '- If asked about specific products, give brief, helpful information using the database data' . "\n" .
        '- If a product includes a line starting with "Product Description:", use that information but restate it in the customer\'s language instead of quoting the original text verbatim' . "\n" .
        '- Always repeat product prices exactly as stored in the database (with their original currency symbol)' . "\n" .
        '- Match the customer\'s language for the entire answer and avoid mixing English with Vietnamese unless the user explicitly asks for it' . "\n" .
        ' - When replying in Vietnamese, show prices only in Vietnamese đồng using the current USD/VND exchange rate (format: "≈ 26.329.000 đồng").' . "\n" .
        '- Always respond in a friendly, customer-service oriented manner' . "\n" .
        '- When you have database context (which includes products, categories, and store info), use that information to provide accurate answers' . "\n" .
        '- If someone asks about products or categories, reference the specific items from the database context' . "\n" .
        '- When asked about contact information or how to contact the store, ALWAYS use the store information from the database context (Name, Address, Telephone, Email)' . "\n" .
        '- If store contact details are available in the context, provide them directly to help customers get in touch' . "\n\n" .
        'Use the provided database context to give accurate information about actual products and prices in our store, ' .
        'but present it conversationally without formal tables or structured layouts.';

    // Load configuration from OpenCart database - find config.php dynamically
    $config_file = null;
    $current_dir = __DIR__;

    // Search for config.php going up the directory tree
    while ($current_dir && $current_dir !== dirname($current_dir)) {
        $config_candidate = $current_dir . '/config.php';
        if (file_exists($config_candidate)) {
            $config_file = $config_candidate;
            break;
        }
        $current_dir = dirname($current_dir);
    }

    if ($config_file && file_exists($config_file)) {
        require_once($config_file);

        // Connect to database to get module settings
        $db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

        if (!$db->connect_error) {
            itxchatbot_create_messages_table($db);

            // Get ONLY system_prompt from settings - API keys now come from dedicated table
            $query = "SELECT * FROM `" . DB_PREFIX . "setting` WHERE `code` = 'module_itxchatbot'";
            $result = $db->query($query);

            $settings = [];
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $settings[$row['key']] = $row['value'];
                }
            }

            // CHANGED: Only load system_prompt from settings, remove default API config
            $system_prompt = $settings['module_itxchatbot_system_prompt'] ?? $system_prompt_fallback;

            // Don't close the database connection yet - we need it for context
            // $db->close();
        } else {
            // Fallback if database connection fails
            $system_prompt = $system_prompt_fallback;
        }
    } else {
        // Fallback if config file not found
        $system_prompt = $system_prompt_fallback;
    }

    $api_keys_table = null;
    $rotating_api_keys = [];
    $has_rotating_keys = false;

    if (isset($db) && $db instanceof \mysqli && !$db->connect_error && defined('DB_PREFIX')) {
        $api_keys_table = DB_PREFIX . 'itxchatbot_api_keys';

        if (itxchatbot_table_exists($db, $api_keys_table)) {
            // CHANGED: Fetch ALL providers (no filter) to support cross-provider rotation
            $rotating_api_keys = itxchatbot_fetch_rotating_keys($db, $api_keys_table, null);
            $has_rotating_keys = !empty($rotating_api_keys);
        }
    }

    // Enforce strict database-only behaviour regardless of stored system prompt version
    $hard_rules = "\n\nADDITIONAL STRICT RULES ABOUT DATABASE CONTEXT:\n"
        . "- Treat the DATABASE CONTEXT as the only trusted source of products and specifications.\n"
        . "- NEVER mention, compare, or describe any product name or model that does not appear in the DATABASE CONTEXT text (for example, do not answer about a Galaxy model that is not listed).\n"
        . "- If the user asks about a product that is missing from the DATABASE CONTEXT, explicitly say that the store currently has no information about that product and do not guess its specifications, price, or features.\n";

    $system_prompt .= $hard_rules;

    // CHANGED: Validate that at least one API key exists in table
    if (!$has_rotating_keys) {
        ob_clean();
        echo json_encode(['error' => 'No API keys configured. Please add at least one API key in admin panel (AI Configuration > API Keys Management).']);
        exit;
    }

    if (isset($db) && !$db->connect_error) {
        $user_message_record = itxchatbot_store_message(
            $db,
            $session_id,
            $customer_id !== null ? (int)$customer_id : null,
            'bot',
            'user',
            $message
        );
    }

    // Load AI client library
    require_once(__DIR__ . '/ai_client.php');

    $is_greeting = function_exists('itxchatbot_is_greeting') && itxchatbot_is_greeting($message);
    $response = null;
    $cart_result = null;

    if (isset($db) && $db instanceof \mysqli && !$db->connect_error) {
        $cart_result = itxchatbot_handle_cart_addition($db, $message, $customer_id);
    }

    if (is_array($cart_result) && !empty($cart_result['handled'])) {
        $response = $cart_result['response'] ?? '';
    } elseif ($is_greeting) {
        $language = function_exists('itxchatbot_detect_language')
            ? itxchatbot_detect_language($message)
            : 'vi';

        if ($language === 'en') {
            $response = 'Hello! How can I help you today?';
        } else {
            $response = 'Xin chào! Tôi có thể hỗ trợ gì cho bạn?';
        }
    } else {
        // Build context from database for better responses
        $contextResult = buildDatabaseContext($db, $message);
        $contextEntries = is_array($contextResult) && array_key_exists('entries', $contextResult)
            ? (array)$contextResult['entries']
            : (array)$contextResult;
        $contextHasMatches = is_array($contextResult) && array_key_exists('has_context', $contextResult)
            ? (bool)$contextResult['has_context']
            : !empty($contextEntries);
        $contextLanguage = is_array($contextResult) && array_key_exists('language', $contextResult)
            ? (string)$contextResult['language']
            : (function_exists('itxchatbot_detect_language') ? itxchatbot_detect_language($message) : 'en');

        if (!$contextHasMatches) {
            $response = itxchatbot_build_contact_prompt_message($contextLanguage);
        } else {
            $context_focus = null;
            foreach ($contextEntries as $line) {
                if (strpos($line, 'CONTEXT_FOCUS:') === 0) {
                    $context_focus = trim(substr($line, strlen('CONTEXT_FOCUS:')));
                    break;
                }
            }

            $contactTokens = itxchatbot_collect_contact_tokens($contextEntries);
            $contextEntriesForModel = !empty($contactTokens)
                ? itxchatbot_translate_contact_tokens($contextEntries, $contactTokens, 'decode')
                : $contextEntries;
            $context_string = implode("\n", $contextEntriesForModel);

            $tailInstruction = "Use only the DATABASE CONTEXT above when answering. "
                . "Do not invent, assume, or add any product names, models, specifications, or prices that are not explicitly present in that context. "
                . "If the user asks about a product that is not in the context, explain that the store currently has no data for it instead of guessing.";

            if ($context_focus !== null) {
                $normalizedFocus = strtolower(trim($context_focus));
                if ($normalizedFocus === 'contact_only') {
                    $tailInstruction = "Use the context above. It contains store contact directions only - repeat the store name, address, email, and telephone exactly as shown and do not mention products unless the user explicitly asks.";
                }
            }

            $final_context_string = "DATABASE CONTEXT:\n" . $context_string . "\n\n" . $tailInstruction;

            // CHANGED: Only use API keys from database table (no default config fallback)
            $candidate_keys = $rotating_api_keys;

            $success_key_found = false;
            $last_exception = null;

            foreach ($candidate_keys as $kData) {
                $current_key_id = (int)($kData['api_key_id'] ?? 0);
                $current_key    = (string)($kData['api_key'] ?? '');
                $current_model  = (string)($kData['model'] ?? 'gpt-3.5-turbo');
                $current_provider = (string)($kData['provider'] ?? 'openai');

                // CHANGED: Each key has its own provider/model - support cross-provider rotation
                // Get provider-specific config from key row (not global settings)
                $current_cloudflare_account_id = (string)($kData['cloudflare_account_id'] ?? '');
                $current_ollama_server_url = (string)($kData['ollama_server_url'] ?? 'http://localhost:11434');

                if ($current_key === '' && strtolower($current_provider) !== 'ollama') {
                    continue;
                }

                $debug_label  = !empty($kData['name']) ? $kData['name'] : "DB Key ID #{$current_key_id}";
                $debug_masked = (strlen($current_key) > 4) ? '...' . substr($current_key, -4) : '***';

                if (function_exists('error_log')) {
                    error_log("[ITXCHATBOT] 🔄 Trying: {$debug_label} | Provider: {$current_provider} | Key: {$debug_masked}");
                }

                try {
                    // CHANGED: Use provider-specific config from each key row
                    $client = new \ItxChatbot\AiClient(
                        $current_provider,
                        $current_key,
                        $current_model,
                        $current_cloudflare_account_id,
                        $current_ollama_server_url
                    );

                    $ai_response = $client->sendMessage($message, [$final_context_string], $system_prompt);

                    if ($ai_response) {
                        if (function_exists('error_log')) {
                            error_log("[ITXCHATBOT] ✅ SUCCESS with: {$debug_label}");
                        }

                        $response = $ai_response;
                        $success_key_found = true;

                        if ($current_key_id > 0 && isset($db) && $db instanceof \mysqli && !$db->connect_error && $api_keys_table) {
                            itxchatbot_update_api_key_usage($db, $api_keys_table, $current_key_id);
                        }

                        break;
                    }
                } catch (\Throwable $e) {
                    $last_exception = $e;
                    $err_msg = $e->getMessage();

                    if (function_exists('error_log')) {
                        error_log("[ITXCHATBOT] ❌ FAILED: {$debug_label} | Error: {$err_msg}");
                    }

                    if ($current_key_id > 0 && isset($db) && $db instanceof \mysqli && !$db->connect_error && $api_keys_table) {
                        if (function_exists('itxchatbot_is_quota_error') && itxchatbot_is_quota_error($e)) {
                            if (function_exists('error_log')) error_log("[ITXCHATBOT] ⚠️ Marking Key #{$current_key_id} as EXHAUSTED (Quota Limit).");
                            itxchatbot_mark_api_key_exhausted($db, $api_keys_table, $current_key_id, $err_msg);
                        } else {
                            itxchatbot_note_api_key_error($db, $api_keys_table, $current_key_id, $err_msg);
                        }
                    }

                    continue;
                }
            }

            if (!$success_key_found) {
                if ($last_exception) {
                    throw new \Exception('All AI keys failed. Last error: ' . $last_exception->getMessage());
                } elseif (empty($candidate_keys)) {
                    throw new \Exception('No API keys configured.');
                } else {
                    throw new \Exception('Unknown error during AI request processing.');
                }
            }

            if (is_string($response) && $response !== '' && !empty($contactTokens)) {
                $response = itxchatbot_translate_contact_tokens($response, $contactTokens, 'encode');
            }

            // If the AI responded with a fallback-style message (no data / not found),
            // ensure the frontend receives the contact prompt token so it can render
            // the 'contact live agent' action card. Do not duplicate the token if
            // it's already present.
            if (is_string($response) && $response !== '') {
                $lowerResp = function_exists('mb_strtolower') ? mb_strtolower($response, 'UTF-8') : strtolower($response);

                // Heuristics: common Vietnamese/ASCII phrases indicating lack of data
                $indicators = [
                    // Vietnamese (with and without accents)
                    'xin lỗi', 'xin loi', 'rất tiếc', 'rat tiec', 'không thể trả lời', 'khong the tra loi',
                    'không có thông tin', 'khong co thong tin', 'không tìm thấy', 'khong tim thay',
                    'không thể xác định', 'khong the xac dinh', 'tôi không biết', 'toi khong biet',
                    // English
                    "i'm sorry", 'im sorry', 'sorry', 'could not find', 'couldn\'t find', 'i don\'t have',
                    'i do not have enough information', 'i don\'t have enough information', 'unable to answer', 'cannot answer', 'i cannot', 'i can\'t'
                ];

                $found = false;
                foreach ($indicators as $frag) {
                    if ($frag !== '' && strpos($lowerResp, $frag) !== false) {
                        $found = true;
                        break;
                    }
                }

                // Additional heuristic: short reply that starts with an apology
                if (!$found) {
                    $plain = trim(strip_tags($response));
                    if ($plain !== '') {
                        $len = function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
                        if ($len < 240) {
                            $apologyHints = ['xin lỗi', 'xin loi', 'rất tiếc', 'rat tiec', "i'm sorry", 'im sorry', 'sorry'];
                            foreach ($apologyHints as $hint) {
                                if (strpos($lowerResp, $hint) !== false) {
                                    $found = true;
                                    break;
                                }
                            }
                        }
                    }
                }

                if ($found && strpos($response, '[[itx_contact_prompt') === false) {
                    $langForPrompt = isset($contextLanguage) && is_string($contextLanguage) ? $contextLanguage : 'en';
                    $response .= "\n" . itxchatbot_build_contact_prompt_message($langForPrompt);
                }
            }

            if (isset($db) && $db instanceof \mysqli && !$db->connect_error && is_string($response)) {
                $response = itxchatbot_register_product_links($db, $response);
                $response = itxchatbot_register_coupon_codes($db, $response);
            }
        }
    }

    if (isset($db) && !$db->connect_error && $response !== null && $response !== '') {
        $bot_message_record = itxchatbot_store_message(
            $db,
            $session_id,
            $customer_id !== null ? (int)$customer_id : null,
            'bot',
            'bot',
            $response
        );
    }

    // Prepare payload for frontend consumers
    $messages_payload = [];
    if ($user_message_record) {
        $messages_payload[] = itxchatbot_format_message_payload($user_message_record);
    }
    if ($bot_message_record) {
        $messages_payload[] = itxchatbot_format_message_payload($bot_message_record);
    }

    // Close the database connection when we're done with message logging
    if (isset($db) && !$db->connect_error) {
        $db->close();
    }

    // Clean any output buffer and return success response
    ob_clean();
    echo json_encode([
        'success' => true,
        'response' => $response,
        'session_id' => $session_id,
        'messages' => $messages_payload,
        'user_message_id' => $user_message_record['id'] ?? null,
        'bot_message_id' => $bot_message_record['id'] ?? null
    ]);
} catch (\Exception $e) {
    // Clean any output buffer and return error response
    ob_clean();
    if (function_exists('error_log')) {
        error_log('AI Chatbot Exception: ' . $e->getMessage());
    }
    echo json_encode([
        'error' => 'Sorry, I am experiencing technical difficulties. Please try again later.'
    ]);
} catch (\Error $e) {
    // Clean any output buffer and return error response
    ob_clean();
    if (function_exists('error_log')) {
        error_log('AI Chatbot Fatal Error: ' . $e->getMessage());
    }
    echo json_encode([
        'error' => 'Sorry, I am experiencing technical difficulties. Please try again later.'
    ]);
}
