<?php

/**
 * Currency and budget helpers that power chatbot context responses.
 */

if (!defined('ITXCHATBOT_USD_TO_VND_RATE')) {
    define('ITXCHATBOT_USD_TO_VND_RATE', 26329);
}

if (!function_exists('itxchatbot_get_dynamic_exchange_rate')) {
    function itxchatbot_get_dynamic_exchange_rate(): float
    {
        if (isset($GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND']) && $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'] > 0) {
            return (float) $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'];
        }

        return ITXCHATBOT_USD_TO_VND_RATE;
    }
}

if (!function_exists('itxchatbot_fetch_google_currency_rate')) {
    function itxchatbot_fetch_google_currency_rate(string $base, string $target): ?float
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $base   = strtoupper(trim($base));
        $target = strtoupper(trim($target));

        if ($base === '' || $target === '') {
            return null;
        }

        if ($base === $target) {
            return 1.0;
        }

        $url = 'https://www.google.com/finance/quote/' . rawurlencode($base) . '-' . rawurlencode($target);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; ITXChatbot/1.0; +https://itxeasy.local)',
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        if (!is_string($response) || $response === '') {
            return null;
        }

        $patterns = [
            '/data-last-price="([\d,\.]+)/u',
            '/class="YMlKec fxKbKc">([\d,\.]+)/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $response, $matches)) {
                $raw  = str_replace(',', '', $matches[1]);
                $rate = (float) $raw;
                if ($rate > 0) {
                    return $rate;
                }
            }
        }

        return null;
    }
}

if (!function_exists('itxchatbot_fetch_google_exchange_rate')) {
    function itxchatbot_fetch_google_exchange_rate(): ?float
    {
        return itxchatbot_fetch_google_currency_rate('USD', 'VND');
    }
}

if (!function_exists('itxchatbot_update_currency_value')) {
    function itxchatbot_update_currency_value(\mysqli $db, string $code, float $value): bool
    {
        if (!itxchatbot_is_valid_db($db) || $value <= 0.0) {
            return false;
        }

        $code = strtoupper(trim($code));
        if ($code === '') {
            return false;
        }

        $formattedValue = number_format($value, 8, '.', '');
        $safeCode       = $db->real_escape_string($code);
        $safeTimestamp  = $db->real_escape_string(date('Y-m-d H:i:s'));

        $sql = "
            UPDATE `" . DB_PREFIX . "currency`
            SET `value` = {$formattedValue},
                `date_modified` = '{$safeTimestamp}'
            WHERE `code` = '{$safeCode}'
        ";

        return $db->query($sql) !== false;
    }
}

if (!function_exists('itxchatbot_get_store_default_currency')) {
    function itxchatbot_get_store_default_currency(\mysqli $db): string
    {
        static $defaultCurrency = null;

        if ($defaultCurrency !== null) {
            return $defaultCurrency;
        }

        $defaultCurrency = 'USD';

        if (!itxchatbot_is_valid_db($db)) {
            return $defaultCurrency;
        }

        $sql = "
            SELECT `value`
            FROM `" . DB_PREFIX . "setting`
            WHERE `store_id` = 0
              AND `code` = 'config'
              AND `key` = 'config_currency'
            LIMIT 1
        ";
        $result = $db->query($sql);

        if ($result && $row = $result->fetch_assoc()) {
            $value = strtoupper(trim($row['value'] ?? ''));
            if ($value !== '') {
                $defaultCurrency = $value;
            }
            $result->free();
        } elseif ($result) {
            $result->free();
        }

        if ($defaultCurrency === '') {
            $defaultCurrency = 'USD';
        }

        return $defaultCurrency;
    }
}

if (!function_exists('itxchatbot_get_active_currency_codes')) {
    function itxchatbot_get_active_currency_codes(\mysqli $db): array
    {
        static $currencyCodes = null;

        if ($currencyCodes !== null) {
            return $currencyCodes;
        }

        $currencyCodes = [];

        if (!itxchatbot_is_valid_db($db)) {
            return $currencyCodes;
        }

        $sql    = "
            SELECT `code`
            FROM `" . DB_PREFIX . "currency`
            WHERE `status` = 1
            ORDER BY `code`
        ";
        $result = $db->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $code = strtoupper(trim($row['code'] ?? ''));
                if ($code === '') {
                    continue;
                }
                $currencyCodes[] = $code;
            }
            $result->free();
        }

        return array_values(array_unique($currencyCodes));
    }
}

if (!function_exists('itxchatbot_load_active_currencies')) {
    function itxchatbot_load_active_currencies(\mysqli $db): array
    {
        static $currencies = null;

        if ($currencies !== null) {
            return $currencies;
        }

        $currencies = [];

        if (!itxchatbot_is_valid_db($db)) {
            return $currencies;
        }

        $sql = "
            SELECT title, code, symbol_left, symbol_right, decimal_place, value
            FROM `" . DB_PREFIX . "currency`
            WHERE status = 1
        ";

        $result = $db->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $code = strtoupper(trim($row['code'] ?? ''));
                if ($code === '') {
                    continue;
                }

                $currencies[$code] = [
                    'title'        => $row['title'] ?? $code,
                    'symbol_left'  => $row['symbol_left'] ?? '',
                    'symbol_right' => $row['symbol_right'] ?? '',
                    'decimal_place' => isset($row['decimal_place']) ? (int)$row['decimal_place'] : 2,
                    'value'        => isset($row['value']) ? (float)$row['value'] : 0.0,
                ];
            }
            $result->free();
        }

        return $currencies;
    }
}

if (!function_exists('itxchatbot_refresh_all_currency_values')) {
    function itxchatbot_refresh_all_currency_values(\mysqli $db): void
    {
        static $initializationRun = false;

        if ($initializationRun) {
            return;
        }
        $initializationRun = true;

        if (!itxchatbot_is_valid_db($db)) {
            return;
        }

        $baseCurrency  = itxchatbot_get_store_default_currency($db);
        $currencyCodes = itxchatbot_get_active_currency_codes($db);

        if (empty($currencyCodes)) {
            return;
        }

        foreach ($currencyCodes as $code) {
            if ($code === $baseCurrency) {
                itxchatbot_update_currency_value($db, $code, 1.0);
                continue;
            }

            $rate = itxchatbot_fetch_google_currency_rate($baseCurrency, $code);

            if ($rate === null || $rate <= 0.0) {
                continue;
            }

            itxchatbot_update_currency_value($db, $code, $rate);

            if ($baseCurrency === 'USD' && $code === 'VND') {
                $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'] = $rate;
            }
        }
    }
}

if (!function_exists('itxchatbot_refresh_exchange_rate')) {
    function itxchatbot_refresh_exchange_rate($db): void
    {
        static $initialized = false;

        if ($initialized || !itxchatbot_is_valid_db($db)) {
            return;
        }

        itxchatbot_refresh_all_currency_values($db);

        $rate = null;

        if (isset($GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND']) && $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'] > 0) {
            $rate = (float) $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'];
        } else {
            $fetchValue = static function (string $code) use ($db) {
                $safeCode = $db->real_escape_string(strtoupper($code));
                $sql      = "
                    SELECT `value`
                    FROM `" . DB_PREFIX . "currency`
                    WHERE `code` = '{$safeCode}' AND `status` = 1
                    LIMIT 1
                ";
                $result   = $db->query($sql);

                if ($result && $row = $result->fetch_assoc()) {
                    $value = isset($row['value']) ? (float) $row['value'] : 0.0;
                    $result->free();
                    return $value;
                }

                if ($result) {
                    $result->free();
                }

                return null;
            };

            $defaultCurrency = itxchatbot_get_store_default_currency($db);
            $usdValue        = $fetchValue('USD');
            $vndValue        = $fetchValue('VND');

            if ($defaultCurrency === 'USD' && $usdValue !== null && $usdValue > 0 && $vndValue !== null && $vndValue > 0) {
                $rate = $vndValue;
            } elseif ($usdValue !== null && $usdValue > 0 && $vndValue !== null && $vndValue > 0) {
                $rate = $vndValue / $usdValue;
            }

            if ($rate === null || $rate <= 0) {
                $googleRate = itxchatbot_fetch_google_exchange_rate();
                if ($googleRate !== null && $googleRate > 0) {
                    $rate = $googleRate;

                    itxchatbot_update_currency_value($db, 'VND', $googleRate);
                }
            }
        }

        if ($rate === null || $rate <= 0) {
            $rate = ITXCHATBOT_USD_TO_VND_RATE;
        }

        $GLOBALS['ITXCHATBOT_DYNAMIC_USD_TO_VND'] = $rate;
        $initialized                               = true;
    }
}

if (!function_exists('itxchatbot_convert_currency')) {
    function itxchatbot_convert_currency($amount, string $fromCurrency, string $toCurrency, \mysqli $db): ?float
    {
        if (!is_numeric($amount)) {
            return null;
        }

        $value = (float)$amount;
        if ($value <= 0) {
            return null;
        }

        $from = strtoupper(trim($fromCurrency));
        $to   = strtoupper(trim($toCurrency));
        if ($from === '' || $to === '') {
            return null;
        }

        if ($from === $to) {
            return $value;
        }

        static $runtimeRates = [];

        $currencies = itxchatbot_load_active_currencies($db);
        $defaultCurrency = itxchatbot_get_store_default_currency($db);

        $resolveValue = static function (string $code) use (&$currencies, $defaultCurrency) {
            if ($code === $defaultCurrency) {
                return 1.0;
            }

            if (!isset($currencies[$code])) {
                return null;
            }

            $stored = isset($currencies[$code]['value'])
                ? (float)$currencies[$code]['value']
                : null;

            if ($stored !== null && $stored > 0) {
                return $stored;
            }

            return null;
        };

        $fromValue = $resolveValue($from);
        $toValue   = $resolveValue($to);

        $needsFetch = [];

        if (($fromValue === null || $fromValue <= 0) && $from !== $defaultCurrency) {
            if (isset($runtimeRates[$from])) {
                $fromValue = $runtimeRates[$from];
            } else {
                $needsFetch[] = $from;
            }
        }

        if (($toValue === null || $toValue <= 0) && $to !== $defaultCurrency) {
            if (isset($runtimeRates[$to])) {
                $toValue = $runtimeRates[$to];
            } else {
                $needsFetch[] = $to;
            }
        }

        if (!empty($needsFetch) && function_exists('itxchatbot_fetch_google_currency_rate')) {
            foreach (array_unique($needsFetch) as $code) {
                $rate = itxchatbot_fetch_google_currency_rate($defaultCurrency, $code);
                if ($rate !== null && $rate > 0) {
                    $runtimeRates[$code] = $rate;

                    if (!isset($currencies[$code])) {
                        $currencies[$code] = [
                            'title' => $code,
                            'symbol_left' => '',
                            'symbol_right' => '',
                            'decimal_place' => 2,
                            'value' => $rate,
                        ];
                    } else {
                        $currencies[$code]['value'] = $rate;
                    }

                    itxchatbot_update_currency_value($db, $code, $rate);
                }
            }

            if (($fromValue === null || $fromValue <= 0) && isset($runtimeRates[$from])) {
                $fromValue = $runtimeRates[$from];
            }

            if (($toValue === null || $toValue <= 0) && isset($runtimeRates[$to])) {
                $toValue = $runtimeRates[$to];
            }
        }

        if ($fromValue === null || $fromValue <= 0 || $toValue === null || $toValue <= 0) {
            if (function_exists('itxchatbot_fetch_google_currency_rate')) {
                $directRate = itxchatbot_fetch_google_currency_rate($from, $to);
                if ($directRate !== null && $directRate > 0) {
                    return $value * $directRate;
                }
            }
            return null;
        }

        return $value * ($toValue / $fromValue);
    }
}

if (!function_exists('itxchatbot_convert_to_usd')) {
    function itxchatbot_convert_to_usd($amount, string $fromCurrency, \mysqli $db): ?float
    {
        return itxchatbot_convert_currency($amount, $fromCurrency, 'USD', $db);
    }
}

if (!function_exists('itxchatbot_format_currency_amount')) {
    function itxchatbot_format_currency_amount(float $amount, string $currencyCode, \mysqli $db, string $language = 'en'): string
    {
        $code = strtoupper(trim($currencyCode));
        $currencies = itxchatbot_load_active_currencies($db);
        $info = $currencies[$code] ?? null;
        $decimals = $info ? max(0, (int)$info['decimal_place']) : 2;

        if ($code === 'VND') {
            $decimals = 0;
        }

        $decimalPoint = $language === 'vi' ? ',' : '.';
        $thousandsSep = $language === 'vi' ? '.' : ',';

        if ($code === 'VND') {
            $decimalPoint = ',';
            $thousandsSep = '.';
        }

        $formatted = number_format($amount, $decimals, $decimalPoint, $thousandsSep);

        if ($code === 'VND') {
            return $formatted . ' đồng';
        }

        if ($info) {
            $symbolLeft = trim((string)$info['symbol_left']);
            $symbolRight = trim((string)$info['symbol_right']);
            if ($symbolLeft !== '') {
                return $symbolLeft . $formatted;
            }
            if ($symbolRight !== '') {
                return $formatted . $symbolRight;
            }
        }

        return $formatted . ' ' . $code;
    }
}

if (!function_exists('itxchatbot_format_budget_display')) {
    function itxchatbot_format_budget_display(?array $budgetDetails, string $language, \mysqli $db): ?string
    {
        if (
            $budgetDetails === null
            || !isset($budgetDetails['amount'], $budgetDetails['currency'])
            || !is_numeric($budgetDetails['amount'])
        ) {
            return null;
        }

        $amount = (float)$budgetDetails['amount'];
        if ($amount <= 0) {
            return null;
        }

        $currencyCode = strtoupper($budgetDetails['currency']);
        $originalDisplay = itxchatbot_format_currency_amount($amount, $currencyCode, $db, $language);

        $vndConverted = itxchatbot_convert_currency($amount, $currencyCode, 'VND', $db);
        if ($vndConverted !== null && $vndConverted > 0) {
            $vndRounded = round($vndConverted / 1000) * 1000;
            $vndDisplay = itxchatbot_format_currency_amount($vndRounded, 'VND', $db, 'vi');
        } else {
            $vndDisplay = null;
        }

        if ($language === 'vi') {
            if ($vndDisplay !== null) {
                return "Ngân sách yêu cầu: {$originalDisplay} (≈ {$vndDisplay})";
            }
            return "Ngân sách yêu cầu: {$originalDisplay}";
        }

        if ($vndDisplay !== null) {
            return "Requested budget: {$originalDisplay} (≈ {$vndDisplay})";
        }

        return "Requested budget: {$originalDisplay}";
    }
}

if (!function_exists('itxchatbot_format_price_display')) {
    function itxchatbot_format_price_display($amount, $language, $currencySymbol = '$')
    {
        if (!is_numeric($amount)) {
            return 'N/A';
        }

        $base = $currencySymbol . number_format((float) $amount, 2);

        if ($language === 'vi' && $currencySymbol === '$') {
            $rate       = itxchatbot_get_dynamic_exchange_rate();
            $vnd        = (float) $amount * $rate;
            $vndRounded = round($vnd / 1000) * 1000;
            $formattedVnd = number_format($vndRounded, 0, ',', '.');

            return "≈ {$formattedVnd} đồng";
        }

        return $base;
    }
}
