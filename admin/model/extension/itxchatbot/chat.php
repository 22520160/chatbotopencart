<?php

namespace Opencart\Admin\Model\Extension\Itxchatbot;

class Chat extends \Opencart\System\Engine\Model
{
    private bool $tableEnsured = false;
    private bool $ratingTableEnsured = false;
    private bool $apiKeysTableEnsured = false;

    public function ensureMessageTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }

        $this->db->query("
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

        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'message_type'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `message_type` enum('text','image') NOT NULL DEFAULT 'text' AFTER `sender`
            ");
        }

        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'attachment'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `attachment` varchar(255) DEFAULT NULL AFTER `message`
            ");
        }

        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'conversation_id'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `conversation_id` int(11) NOT NULL DEFAULT 1 AFTER `session_id`
            ");
        }

        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_messages` LIKE 'conversation_status'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_messages`
                ADD `conversation_status` enum('active','ended') NOT NULL DEFAULT 'active' AFTER `attachment`
            ");
        }

        $this->tableEnsured = true;
    }

    private function ensureRatingTable(): void
    {
        if ($this->ratingTableEnsured) {
            return;
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "itxchatbot_ratings` (
                `rating_id` int(11) NOT NULL AUTO_INCREMENT,
                `session_id` varchar(128) NOT NULL,
                `conversation_id` int(11) NOT NULL DEFAULT 1,
                `customer_id` int(11) DEFAULT NULL,
                `agent_id` int(11) DEFAULT NULL,
                `score` tinyint(1) NOT NULL,
                `comment` text DEFAULT NULL,
                `date_added` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `date_modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`rating_id`),
                UNIQUE KEY `session_conversation` (`session_id`, `conversation_id`),
                KEY `agent_id` (`agent_id`),
                KEY `conversation_id` (`conversation_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_ratings` LIKE 'conversation_id'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_ratings`
                ADD `conversation_id` int(11) NOT NULL DEFAULT 1 AFTER `session_id`
            ");
        }

        $legacyIndex = $this->db->query("SHOW INDEX FROM `" . DB_PREFIX . "itxchatbot_ratings` WHERE Key_name = 'session_id'");
        if ($legacyIndex->num_rows) {
            $this->db->query("ALTER TABLE `" . DB_PREFIX . "itxchatbot_ratings` DROP INDEX `session_id`");
        }

        $sessionConversation = $this->db->query("SHOW INDEX FROM `" . DB_PREFIX . "itxchatbot_ratings` WHERE Key_name = 'session_conversation'");
        if (!$sessionConversation->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_ratings`
                ADD UNIQUE KEY `session_conversation` (`session_id`, `conversation_id`)
            ");
        }

        $conversationIndex = $this->db->query("SHOW INDEX FROM `" . DB_PREFIX . "itxchatbot_ratings` WHERE Key_name = 'conversation_id'");
        if (!$conversationIndex->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_ratings`
                ADD KEY `conversation_id` (`conversation_id`)
            ");
        }

        $this->ratingTableEnsured = true;
    }

    public function ensureApiKeysTable(): void
    {
        if ($this->apiKeysTableEnsured) {
            return;
        }

        // Create API keys table if not exists
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "itxchatbot_api_keys` (
                `api_key_id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(255) NOT NULL,
                `provider` varchar(50) NOT NULL,
                `model` varchar(100) DEFAULT NULL,
                `api_key` text NOT NULL,
                `cloudflare_account_id` varchar(255) DEFAULT NULL,
                `ollama_server_url` varchar(255) DEFAULT 'http://localhost:11434',
                `priority` int(11) NOT NULL DEFAULT 1,
                `is_active` tinyint(1) NOT NULL DEFAULT 1,
                `is_exhausted` tinyint(1) NOT NULL DEFAULT 0,
                `last_error` varchar(255) DEFAULT NULL,
                `last_used_at` datetime DEFAULT NULL,
                `date_added` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `date_modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`api_key_id`),
                KEY `idx_provider_active` (`provider`, `is_active`, `is_exhausted`, `priority`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Add cloudflare_account_id column if not exists
        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_api_keys` LIKE 'cloudflare_account_id'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_api_keys`
                ADD `cloudflare_account_id` varchar(255) DEFAULT NULL AFTER `api_key`
            ");
        }

        // Add ollama_server_url column if not exists
        $column = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "itxchatbot_api_keys` LIKE 'ollama_server_url'");
        if (!$column->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_api_keys`
                ADD `ollama_server_url` varchar(255) DEFAULT 'http://localhost:11434' AFTER `cloudflare_account_id`
            ");
        }

        // Add index if not exists
        $index = $this->db->query("SHOW INDEX FROM `" . DB_PREFIX . "itxchatbot_api_keys` WHERE Key_name = 'idx_provider_active'");
        if (!$index->num_rows) {
            $this->db->query("
                ALTER TABLE `" . DB_PREFIX . "itxchatbot_api_keys`
                ADD INDEX `idx_provider_active` (`provider`, `is_active`, `is_exhausted`, `priority`)
            ");
        }

        $this->apiKeysTableEnsured = true;
    }

    private function resolveConversationId(string $session_id, ?int $preferred = null): int
    {
        if ($preferred !== null && $preferred > 0) {
            return $preferred;
        }

        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $query = $this->db->query("
            SELECT conversation_id, conversation_status
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '" . $session_sql . "'
            ORDER BY message_id DESC
            LIMIT 1
        ");

        if ($query->num_rows) {
            $conversation_id = isset($query->row['conversation_id'])
                ? (int)$query->row['conversation_id']
                : 0;
            $status = isset($query->row['conversation_status'])
                ? strtolower((string)$query->row['conversation_status'])
                : 'active';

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

    public function getLatestConversationId(string $session_id): int
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $query = $this->db->query("
            SELECT conversation_id
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '" . $session_sql . "'
            ORDER BY message_id DESC
            LIMIT 1
        ");

        if ($query->num_rows && isset($query->row['conversation_id'])) {
            $conversation_id = (int)$query->row['conversation_id'];
            return $conversation_id > 0 ? $conversation_id : 1;
        }

        return 1;
    }

    public function getConversationSummaries(int $limit = 50): array
    {
        $this->ensureMessageTable();
        $this->ensureRatingTable();

        $limit = max(1, min(200, $limit));

        $sql = "
            SELECT latest.session_id,
                latest.conversation_id,
                latest.customer_id,
                latest.sender AS last_sender,
                latest.message AS last_message,
                latest.message_type AS last_message_type,
                latest.attachment AS last_attachment,
                latest.conversation_status,
                latest.date_added,
                c.firstname AS customer_firstname,
                c.lastname AS customer_lastname,
                c.email AS customer_email,
                COALESCE(agent_last.message_id, 0) AS last_agent_message_id,
                (
                    SELECT COUNT(*)
                    FROM `" . DB_PREFIX . "itxchatbot_messages` AS pending
                    WHERE pending.session_id = latest.session_id
                        AND pending.channel = 'agent'
                        AND pending.sender = 'user'
                        AND pending.message_id > COALESCE(agent_last.message_id, 0)
                ) AS pending_user_messages,
                rating.score AS rating_score,
                rating.comment AS rating_comment,
                rating.date_added AS rating_date_added
            FROM `" . DB_PREFIX . "itxchatbot_messages` AS latest
            INNER JOIN (
                SELECT session_id, MAX(message_id) AS last_message_id
                FROM `" . DB_PREFIX . "itxchatbot_messages`
                WHERE channel = 'agent'
                GROUP BY session_id
            ) AS last_map ON last_map.session_id = latest.session_id AND last_map.last_message_id = latest.message_id
            LEFT JOIN (
                SELECT session_id, MAX(message_id) AS message_id
                FROM `" . DB_PREFIX . "itxchatbot_messages`
                WHERE channel = 'agent' AND sender = 'agent'
                GROUP BY session_id
            ) AS agent_last ON agent_last.session_id = latest.session_id
            LEFT JOIN `" . DB_PREFIX . "itxchatbot_ratings` AS rating ON rating.session_id = latest.session_id AND rating.conversation_id = latest.conversation_id
            LEFT JOIN `" . DB_PREFIX . "customer` AS c ON c.customer_id = latest.customer_id
            WHERE latest.channel = 'agent'
            ORDER BY latest.date_added DESC
            LIMIT " . (int)$limit;

        $query = $this->db->query($sql);

        $conversations = [];

        foreach ($query->rows as $row) {
            $timestamp = $row['date_added'];
            $firstName = $row['customer_firstname'] ?? '';
            $lastName = $row['customer_lastname'] ?? '';
            $customerName = trim($firstName . ' ' . $lastName);

            if ($customerName === '' && !empty($row['customer_email'])) {
                $customerName = $row['customer_email'];
            }

            $conversations[] = [
                'session_id' => $row['session_id'],
                'conversation_id' => $row['conversation_id'] !== null ? (int)$row['conversation_id'] : null,
                'customer_id' => $row['customer_id'] !== null ? (int)$row['customer_id'] : null,
                'customer_name' => $customerName !== '' ? $customerName : null,
                'last_sender' => $row['last_sender'],
                'last_message' => $row['last_message'],
                'message_type' => $row['last_message_type'] ?? 'text',
                'attachment' => $row['last_attachment'] ?? null,
                'conversation_status' => $row['conversation_status'] ?? 'active',
                'date_added' => $timestamp,
                'time' => date('H:i', strtotime($timestamp)),
                'pending_user_messages' => (int)$row['pending_user_messages']
            ];
        }

        return $conversations;
    }

    public function getConversationMessages(string $session_id, int $last_id = 0, int $limit = 200): array
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $last_id = max(0, $last_id);
        $limit = $last_id === 0 ? max(1, $limit) : 0;

        $sql = "
            SELECT m.message_id,
                m.session_id,
                m.conversation_id,
                m.customer_id,
                m.agent_id,
                m.channel,
                m.sender,
                m.message_type,
                m.message,
                m.attachment,
                m.date_added,
                CONCAT(u.firstname, ' ', u.lastname) AS agent_username
            FROM `" . DB_PREFIX . "itxchatbot_messages` AS m
            LEFT JOIN `" . DB_PREFIX . "user` AS u ON m.agent_id = u.user_id
            WHERE m.session_id = '" . $session_sql . "'";

        if ($last_id > 0) {
            $sql .= " AND m.message_id > " . (int)$last_id;
        }

        $sql .= " ORDER BY m.message_id ASC";

        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $query = $this->db->query($sql);

        $messages = [];
        $latest_id = $last_id;

        foreach ($query->rows as $row) {
            $message_id = (int)$row['message_id'];
            $timestamp = $row['date_added'];

            $agent_name = isset($row['agent_username']) ? trim($row['agent_username']) : null;
            if ($agent_name === '') {
                $agent_name = null;
            }

            $messages[] = [
                'id' => $message_id,
                'session_id' => $row['session_id'],
                'conversation_id' => $row['conversation_id'] !== null ? (int)$row['conversation_id'] : null,
                'customer_id' => $row['customer_id'] !== null ? (int)$row['customer_id'] : null,
                'agent_id' => $row['agent_id'] !== null ? (int)$row['agent_id'] : null,
                'agent_name' => $agent_name,
                'channel' => $row['channel'],
                'sender' => $row['sender'],
                'type' => $row['message_type'] ?? 'text',
                'message' => $row['message'],
                'attachment' => $row['attachment'] ?? null,
                'date_added' => $timestamp,
                'time' => date('H:i', strtotime($timestamp))
            ];

            $latest_id = $message_id;
        }

        return [
            'messages' => $messages,
            'last_id' => $latest_id
        ];
    }

    public function getLatestCustomerId(string $session_id): ?int
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);

        $query = $this->db->query("
            SELECT customer_id
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '" . $session_sql . "'
              AND customer_id IS NOT NULL
            ORDER BY message_id DESC
            LIMIT 1
        ");

        if ($query->num_rows && $query->row['customer_id'] !== null) {
            return (int)$query->row['customer_id'];
        }

        return null;
    }

    public function addAgentMessage(
        string $session_id,
        int $agent_id,
        string $message,
        ?int $customer_id = null,
        ?string $attachment = null,
        string $message_type = 'text'
    ): array {
        $this->ensureMessageTable();

        $created_at = date('Y-m-d H:i:s');
        $conversation_id = $this->resolveConversationId($session_id);

        $session_sql = $this->db->escape($session_id);
        $message_sql = $this->db->escape($message);
        $created_sql = $this->db->escape($created_at);
        $customer_sql = $customer_id !== null ? (int)$customer_id : 'NULL';
        $attachment_sql = $attachment !== null ? "'" . $this->db->escape($attachment) . "'" : 'NULL';
        $message_type_sql = $this->db->escape($message_type);
        $conversation_sql = (int)$conversation_id;

        $this->db->query("
            INSERT INTO `" . DB_PREFIX . "itxchatbot_messages`
            SET
                `session_id` = '" . $session_sql . "',
                `conversation_id` = " . $conversation_sql . ",
                `customer_id` = " . $customer_sql . ",
                `agent_id` = " . (int)$agent_id . ",
                `channel` = 'agent',
                `sender` = 'agent',
                `message_type` = '" . $message_type_sql . "',
                `message` = '" . $message_sql . "',
                `attachment` = " . $attachment_sql . ",
                `date_added` = '" . $created_sql . "'
        ");

        $message_id = (int)$this->db->getLastId();

        $agent_query = $this->db->query("SELECT CONCAT(firstname, ' ', lastname) AS agent_name FROM `" . DB_PREFIX . "user` WHERE user_id = " . (int)$agent_id . " LIMIT 1");
        $agent_name = $agent_query->num_rows ? trim($agent_query->row['agent_name']) : null;
        if ($agent_name === '') {
            $agent_name = null;
        }

        return [
            'id' => $message_id,
            'session_id' => $session_id,
            'conversation_id' => $conversation_id,
            'customer_id' => $customer_id,
            'agent_id' => $agent_id,
            'agent_name' => $agent_name,
            'channel' => 'agent',
            'sender' => 'agent',
            'type' => $message_type,
            'message' => $message,
            'attachment' => $attachment,
            'date_added' => $created_at,
            'time' => date('H:i', strtotime($created_at))
        ];
    }

    public function getConversationStatus(string $session_id): string
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);

        $query = $this->db->query("
            SELECT conversation_status
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '" . $session_sql . "'
            ORDER BY message_id DESC
            LIMIT 1
        ");

        if ($query->num_rows && isset($query->row['conversation_status'])) {
            return $query->row['conversation_status'];
        }

        return 'active';
    }

    public function getAgentRating(string $session_id, ?int $conversation_id = null): ?array
    {
        $this->ensureRatingTable();

        $session_sql = $this->db->escape($session_id);
        $sql = "
            SELECT *
            FROM `" . DB_PREFIX . "itxchatbot_ratings`
            WHERE session_id = '" . $session_sql . "'
        ";

        if ($conversation_id !== null) {
            $sql .= " AND conversation_id = " . (int)$conversation_id;
        }

        $sql .= "
            ORDER BY conversation_id DESC, rating_id DESC
            LIMIT 1
        ";

        $query = $this->db->query($sql);

        if (!$query->num_rows) {
            return null;
        }

        $row = $query->row;

        return [
            'rating_id' => (int)$row['rating_id'],
            'session_id' => $row['session_id'],
            'conversation_id' => $row['conversation_id'] !== null ? (int)$row['conversation_id'] : null,
            'customer_id' => $row['customer_id'] !== null ? (int)$row['customer_id'] : null,
            'agent_id' => $row['agent_id'] !== null ? (int)$row['agent_id'] : null,
            'score' => (int)$row['score'],
            'comment' => $row['comment'],
            'date_added' => $row['date_added'],
            'date_modified' => $row['date_modified']
        ];
    }
}
