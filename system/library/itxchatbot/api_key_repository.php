<?php

/**
 * Repository quản lý bảng {DB_PREFIX}itxchatbot_api_keys
 *
 */
class ItxchatbotApiKeyRepository
{
    protected $db;
    protected $table;

    public function __construct($registry)
    {
        $this->db    = $registry->get('db');
        $this->table = DB_PREFIX . 'itxchatbot_api_keys';
    }

    public function getAvailableKeys(?string $provider = null): array
    {
        $sql = "SELECT * FROM `{$this->table}` 
                WHERE `is_active` = 1
                  AND `is_exhausted` = 0";

        if ($provider !== null && $provider !== '') {
            $providerEscaped = $this->db->escape($provider);
            $sql             .= " AND `provider` = '{$providerEscaped}'";
        }

        $sql .= " ORDER BY `priority` ASC, `api_key_id` ASC";

        $query = $this->db->query($sql);

        return $query->rows ?? [];
    }

    public function markExhausted(int $api_key_id, string $errorMessage = ''): void
    {
        $api_key_id    = (int)$api_key_id;
        $errorEscaped  = $this->db->escape($errorMessage);

        $sql = "
            UPDATE `{$this->table}`
            SET `is_exhausted` = 1,
                `last_error`   = '{$errorEscaped}',
                `last_used_at` = NOW()
            WHERE `api_key_id` = {$api_key_id}
        ";

        $this->db->query($sql);
    }

    public function updateLastUsed(int $api_key_id): void
    {
        $api_key_id = (int)$api_key_id;

        $sql = "
            UPDATE `{$this->table}`
            SET `last_used_at` = NOW(),
                `last_error`   = NULL
            WHERE `api_key_id` = {$api_key_id}
        ";

        $this->db->query($sql);
    }

    public function resetExhausted(int $api_key_id): void
    {
        $api_key_id = (int)$api_key_id;

        $sql = "
            UPDATE `{$this->table}`
            SET `is_exhausted` = 0,
                `last_error`   = NULL
            WHERE `api_key_id` = {$api_key_id}
        ";

        $this->db->query($sql);
    }

    public function getAll(): array
    {
        $sql   = "SELECT * FROM `{$this->table}` ORDER BY `priority` ASC, `api_key_id` ASC";
        $query = $this->db->query($sql);

        return $query->rows ?? [];
    }

    public function getById(int $api_key_id): ?array
    {
        $api_key_id = (int)$api_key_id;

        $sql   = "SELECT * FROM `{$this->table}` WHERE `api_key_id` = {$api_key_id} LIMIT 1";
        $query = $this->db->query($sql);

        return $query->row ?: null;
    }

    public function save(array $data): int
    {
        $api_key_id = isset($data['api_key_id']) ? (int)$data['api_key_id'] : 0;

        $name      = $this->db->escape($data['name'] ?? '');
        $provider  = $this->db->escape($data['provider'] ?? 'openai');
        $model     = $this->db->escape($data['model'] ?? '');
        $api_key   = $this->db->escape($data['api_key'] ?? '');
        $priority  = (int)($data['priority'] ?? 1);
        $is_active = !empty($data['is_active']) ? 1 : 0;

        if ($api_key_id > 0) {
            // Update
            $sql = "
                UPDATE `{$this->table}`
                SET `name`       = '{$name}',
                    `provider`   = '{$provider}',
                    `model`      = '{$model}',
                    `api_key`    = '{$api_key}',
                    `priority`   = {$priority},
                    `is_active`  = {$is_active},
                    `date_modified` = NOW()
                WHERE `api_key_id` = {$api_key_id}
            ";

            $this->db->query($sql);
        } else {
            // Insert
            $sql = "
                INSERT INTO `{$this->table}`
                    (`name`, `provider`, `model`, `api_key`, `priority`, `is_active`, `is_exhausted`, `date_added`, `date_modified`)
                VALUES
                    ('{$name}', '{$provider}', '{$model}', '{$api_key}', {$priority}, {$is_active}, 0, NOW(), NOW())
            ";

            $this->db->query($sql);

            $api_key_id = (int)$this->db->getLastId();
        }

        return $api_key_id;
    }

    public function delete(int $api_key_id): void
    {
        $api_key_id = (int)$api_key_id;

        $sql = "DELETE FROM `{$this->table}` WHERE `api_key_id` = {$api_key_id}";

        $this->db->query($sql);
    }
}
