<?php

/**
 * Core database helpers for chatbot context building.
 */

if (!function_exists('itxchatbot_is_valid_db')) {
    function itxchatbot_is_valid_db($db)
    {
        if (!$db) {
            return false;
        }

        if (!method_exists($db, 'query')) {
            return false;
        }

        if (property_exists($db, 'connect_error') && !empty($db->connect_error)) {
            return false;
        }

        return true;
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

if (!function_exists('itxchatbot_canonical_product_condition')) {
    function itxchatbot_canonical_product_condition(string $alias = 'p'): string
    {
        $alias = preg_replace('/[^a-z0-9_]/i', '', $alias);
        if ($alias === '') {
            $alias = 'p';
        }

        $keyExpression = "COALESCE(NULLIF({$alias}.model, ''), CONCAT('ID:', {$alias}.product_id))";

        return "{$alias}.product_id = (
            SELECT MIN(pcanon.product_id)
            FROM `" . DB_PREFIX . "product` pcanon
            WHERE pcanon.status = 1
              AND COALESCE(NULLIF(pcanon.model, ''), CONCAT('ID:', pcanon.product_id)) = {$keyExpression}
        )";
    }
}
