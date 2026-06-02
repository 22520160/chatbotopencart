<?php

namespace Opencart\Catalog\Model\Extension\Itxchatbot;

class Chat extends \Opencart\System\Engine\Model
{
    private bool $tableEnsured = false;
    private bool $ratingTableEnsured = false;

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
                KEY `customer_id` (`customer_id`),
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

        $unique = $this->db->query("SHOW INDEX FROM `" . DB_PREFIX . "itxchatbot_ratings` WHERE Key_name = 'session_id'");
        if ($unique->num_rows) {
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

    public function addMessage(
        string $session_id,
        string $channel,
        string $sender,
        string $message,
        ?int $customer_id = null,
        ?int $agent_id = null,
        ?string $created_at = null,
        string $message_type = 'text',
        ?string $attachment = null,
        ?int $conversation_id = null
    ): array {
        $this->ensureMessageTable();

        $created_at = $created_at ?: date('Y-m-d H:i:s');
        $conversation_id = $this->resolveConversationId($session_id, $conversation_id);

        $session_sql = $this->db->escape($session_id);
        $channel_sql = $this->db->escape($channel);
        $sender_sql = $this->db->escape($sender);
        $message_sql = $this->db->escape($message);
        $created_sql = $this->db->escape($created_at);
        $message_type_sql = $this->db->escape($message_type);
        $attachment_sql = $attachment !== null ? "'" . $this->db->escape($attachment) . "'" : 'NULL';
        $conversation_sql = (int)$conversation_id;

        $customer_sql = $customer_id !== null ? (int)$customer_id : 'NULL';
        $agent_sql = $agent_id !== null ? (int)$agent_id : 'NULL';

        $this->db->query("
            INSERT INTO `" . DB_PREFIX . "itxchatbot_messages`
            SET
                `session_id` = '" . $session_sql . "',
                `conversation_id` = " . $conversation_sql . ",
                `customer_id` = " . $customer_sql . ",
                `agent_id` = " . $agent_sql . ",
                `channel` = '" . $channel_sql . "',
                `sender` = '" . $sender_sql . "',
                `message_type` = '" . $message_type_sql . "',
                `message` = '" . $message_sql . "',
                `attachment` = " . $attachment_sql . ",
                `date_added` = '" . $created_sql . "'
        ");

        $message_id = (int)$this->db->getLastId();

        return [
            'id' => $message_id,
            'session_id' => $session_id,
            'conversation_id' => $conversation_id,
            'customer_id' => $customer_id,
            'agent_id' => $agent_id,
            'channel' => $channel,
            'sender' => $sender,
            'type' => $message_type,
            'message' => $message,
            'attachment' => $attachment,
            'date_added' => $created_at,
            'time' => date('H:i', strtotime($created_at))
        ];
    }

    private function resolveConversationId(string $session_id, ?int $preferred = null): int
    {
        if ($preferred !== null && $preferred > 0) {
            return $preferred;
        }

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

    public function getMessages(string $session_id, int $last_id = 0, int $limit = 200): array
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $last_id = max(0, $last_id);
        $limit = $last_id === 0 ? max(1, $limit) : 0;

        $sql = "SELECT m.`message_id`, m.`session_id`, m.`conversation_id`, m.`customer_id`, m.`agent_id`, m.`channel`, m.`sender`, m.`message_type`, m.`message`, m.`attachment`, m.`date_added`, 
                       CONCAT(u.`firstname`, ' ', u.`lastname`) AS agent_name
                FROM `" . DB_PREFIX . "itxchatbot_messages` AS m
                LEFT JOIN `" . DB_PREFIX . "user` AS u ON m.`agent_id` = u.`user_id`
                WHERE m.`session_id` = '" . $session_sql . "'";

        if ($last_id > 0) {
            $sql .= " AND m.`message_id` > " . (int)$last_id;
        }

        $sql .= " ORDER BY m.`message_id` ASC";

        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }

        $query = $this->db->query($sql);

        $messages = [];
        $latest_id = $last_id;
        $current_conversation_id = null;

        foreach ($query->rows as $row) {
            $message_id = (int)$row['message_id'];
            $timestamp = $row['date_added'];
            $current_conversation_id = isset($row['conversation_id'])
                ? (int)$row['conversation_id']
                : $current_conversation_id;

            $agent_name = isset($row['agent_name']) ? trim($row['agent_name']) : null;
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

        $agent_summary = null;
        if ($current_conversation_id === null) {
            $current_conversation_id = $this->getLatestConversationId($session_id);
        }
        $latest_agent_id = $this->getLatestAgentId($session_id, $current_conversation_id);
        if ($latest_agent_id) {
            $agent_summary = $this->getAgentRatingSummaryByAgentId($latest_agent_id);
        }

        return [
            'messages' => $messages,
            'last_id' => $latest_id,
            'agent_summary' => $agent_summary,
            'conversation_id' => $current_conversation_id
        ];
    }

    public function clearHistory(string $session_id): void
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $this->db->query("DELETE FROM `" . DB_PREFIX . "itxchatbot_messages` WHERE `session_id` = '" . $session_sql . "'");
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

    public function endConversation(string $session_id): int
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $conversation_id = $this->getLatestConversationId($session_id);

        $this->db->query("
            UPDATE `" . DB_PREFIX . "itxchatbot_messages`
            SET conversation_status = 'ended'
            WHERE session_id = '" . $session_sql . "'
              AND conversation_id = " . (int)$conversation_id . "
        ");

        return $conversation_id;
    }

    public function getLatestAgentId(string $session_id, ?int $conversation_id = null): ?int
    {
        $this->ensureMessageTable();

        $session_sql = $this->db->escape($session_id);
        $sql = "
            SELECT agent_id
            FROM `" . DB_PREFIX . "itxchatbot_messages`
            WHERE session_id = '" . $session_sql . "'
              AND agent_id IS NOT NULL
        ";

        if ($conversation_id !== null) {
            $sql .= " AND conversation_id = " . (int)$conversation_id;
        }

        $sql .= "
            ORDER BY message_id DESC
            LIMIT 1
        ";

        $query = $this->db->query($sql);

        if ($query->num_rows && $query->row['agent_id'] !== null) {
            return (int)$query->row['agent_id'];
        }

        return null;
    }

    public function saveAgentRating(string $session_id, int $score, ?string $comment = null, ?int $customer_id = null, ?int $conversation_id = null): array
    {
        $this->ensureRatingTable();
        $this->ensureMessageTable();

        $score = max(1, min(5, $score));
        $conversation_id = $conversation_id ?? $this->getLatestConversationId($session_id);
        if ($conversation_id <= 0) {
            $conversation_id = 1;
        }

        $session_sql = $this->db->escape($session_id);
        $conversation_sql = (int)$conversation_id;
        $comment_sql = $comment !== null ? "'" . $this->db->escape($comment) . "'" : 'NULL';
        $customer_sql = $customer_id !== null ? (int)$customer_id : 'NULL';
        $agent_id = $this->getLatestAgentId($session_id, $conversation_id);
        $agent_sql = $agent_id !== null ? (int)$agent_id : 'NULL';

        $existing = $this->db->query("
            SELECT rating_id
            FROM `" . DB_PREFIX . "itxchatbot_ratings`
            WHERE session_id = '" . $session_sql . "'
              AND conversation_id = " . $conversation_sql . "
            LIMIT 1
        ");

        if ($existing->num_rows) {
            $rating_id = (int)$existing->row['rating_id'];
            $this->db->query("
                UPDATE `" . DB_PREFIX . "itxchatbot_ratings`
                SET
                    `score` = " . (int)$score . ",
                    `comment` = " . $comment_sql . ",
                    `customer_id` = " . $customer_sql . ",
                    `agent_id` = " . $agent_sql . "
                WHERE rating_id = " . $rating_id . "
            ");
        } else {
            $this->db->query("
                INSERT INTO `" . DB_PREFIX . "itxchatbot_ratings`
                SET
                    `session_id` = '" . $session_sql . "',
                    `conversation_id` = " . $conversation_sql . ",
                    `customer_id` = " . $customer_sql . ",
                    `agent_id` = " . $agent_sql . ",
                    `score` = " . (int)$score . ",
                    `comment` = " . $comment_sql . "
            ");
            $rating_id = (int)$this->db->getLastId();
        }

        return $this->getAgentRating($session_id, $conversation_id) ?? [
            'rating_id' => $rating_id,
            'session_id' => $session_id,
            'conversation_id' => $conversation_id,
            'score' => $score,
            'comment' => $comment,
            'agent_id' => $agent_id,
            'customer_id' => $customer_id,
            'date_added' => date('Y-m-d H:i:s'),
            'date_modified' => date('Y-m-d H:i:s'),
        ];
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
        $rating_conversation_id = isset($row['conversation_id']) ? (int)$row['conversation_id'] : null;

        $rating_time = $row['date_modified'] ?? $row['date_added'] ?? null;
        $rating_timestamp = $rating_time ? strtotime($rating_time) : false;

        if ($rating_timestamp !== false) {
            $message_sql = "
                SELECT MAX(date_added) AS latest_message
                FROM `" . DB_PREFIX . "itxchatbot_messages`
                WHERE session_id = '" . $session_sql . "'
            ";

            if ($rating_conversation_id !== null) {
                $message_sql .= " AND conversation_id = " . (int)$rating_conversation_id;
            }

            $message_query = $this->db->query($message_sql);

            $latest_timestamp = ($message_query->num_rows && !empty($message_query->row['latest_message']))
                ? strtotime($message_query->row['latest_message'])
                : false;

            if ($latest_timestamp !== false && $latest_timestamp > $rating_timestamp) {
                return null;
            }
        }

        return [
            'rating_id' => (int)$row['rating_id'],
            'session_id' => $row['session_id'],
            'conversation_id' => $rating_conversation_id,
            'customer_id' => $row['customer_id'] !== null ? (int)$row['customer_id'] : null,
            'agent_id' => $row['agent_id'] !== null ? (int)$row['agent_id'] : null,
            'score' => (int)$row['score'],
            'comment' => $row['comment'],
            'date_added' => $row['date_added'],
            'date_modified' => $row['date_modified']
        ];
    }

    public function getAgentRatingSummaryByAgentId(int $agent_id): ?array
    {
        $this->ensureRatingTable();

        if ($agent_id <= 0) {
            return null;
        }

        $query = $this->db->query("
            SELECT AVG(score) AS avg_score, COUNT(*) AS total_reviews
            FROM `" . DB_PREFIX . "itxchatbot_ratings`
            WHERE agent_id = " . (int)$agent_id . "
        ");

        if (!$query->num_rows || (int)$query->row['total_reviews'] === 0) {
            return null;
        }

        return [
            'agent_id' => (int)$agent_id,
            'average' => round((float)$query->row['avg_score'], 1),
            'count' => (int)$query->row['total_reviews']
        ];
    }

    public function getRecentRatings(int $limit = 20): array
    {
        $this->ensureRatingTable();

        $limit = max(1, min(200, $limit));

        $query = $this->db->query("
            SELECT *
            FROM `" . DB_PREFIX . "itxchatbot_ratings`
            ORDER BY date_added DESC
            LIMIT " . (int)$limit . "
        ");

        return array_map(static function (array $row): array {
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
        }, $query->rows);
    }
}
