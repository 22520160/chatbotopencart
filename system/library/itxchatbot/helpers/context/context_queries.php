<?php

/**
 * Product search, filter, and keyword utilities.
 */

if (!function_exists('itxchatbot_detect_comparison_type')) {
    function itxchatbot_detect_comparison_type(string $message): ?string
    {
        $ascii = itxchatbot_keyword_ascii($message);
        if ($ascii === '') {
            return null;
        }

        $text = ' ' . strtolower($ascii) . ' ';

        $patterns = [
            'phone' => [
                'dien thoai',
                'smartphone',
                'phone',
                'phones',
                'mobile',
                'galaxy',
            ],
            'laptop' => [
                'laptop',
                'notebook',
                'macbook',
                'may tinh xach tay',
            ],
            'tablet' => [
                'tablet',
                'may tinh bang',
                'ipad',
                'tab ',
            ],
            'headphone' => [
                'tai nghe',
                'headphone',
                'headphones',
                'earbud',
                'earbuds',
                'earphone',
                'earphones',
            ],
            'camera' => [
                'may anh',
                'camera',
                'dslr',
                'mirrorless',
            ],
        ];

        foreach ($patterns as $type => $keywords) {
            foreach ($keywords as $kw) {
                $kw = trim($kw);
                if ($kw === '') {
                    continue;
                }
                if (strpos($text, $kw) !== false) {
                    return $type;
                }
            }
        }

        return null;
    }
}

if (!function_exists('itxchatbot_force_group_comparison')) {
    function itxchatbot_force_group_comparison(array $explicitTargets, ?string $comparisonType): bool
    {
        if ($comparisonType === null) {
            return false;
        }
        if (count($explicitTargets) < 2) {
            return false;
        }

        $second = $explicitTargets[1] ?? '';
        $secondAscii = itxchatbot_keyword_ascii($second);
        if ($secondAscii === '') {
            return false;
        }

        // Only trigger when user clearly says "<category> khac"
        if (strpos($secondAscii, 'khac') === false) {
            return false;
        }

        // Accept for known product types (phone, laptop, tablet, headphone, camera)
        $allowedTypes = ['phone', 'laptop', 'tablet', 'headphone', 'camera'];
        return in_array($comparisonType, $allowedTypes, true);
    }
}

if (!function_exists('itxchatbot_fetch_products_by_tokens')) {
    function itxchatbot_fetch_products_by_tokens($db, array $tokens, $languageId = 1, $limit = 3, $requireAllTokens = true, $useCanonical = true)
    {
        $cleanTokens = [];
        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            if (strlen($token) < 2) {
                continue;
            }
            $cleanTokens[] = $token;
        }

        if (empty($cleanTokens)) {
            return [];
        }

        $matchClauses = [];
        $scoreParts = [];
        foreach ($cleanTokens as $token) {
            $escaped = $db->real_escape_string($token);
            $matchClause = "(pd.name COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' OR p.model COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' OR pd.description COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%')";
            $matchClauses[] = $matchClause;
            $scoreParts[] = "(CASE WHEN pd.name COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 3 ELSE 0 END
                           + CASE WHEN p.model COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 3 ELSE 0 END
                           + CASE WHEN pd.description COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 1 ELSE 0 END)";
        }

        $logic = $requireAllTokens ? ' AND ' : ' OR ';
        $matchExpression = implode(" {$logic} ", $matchClauses);
        $scoreExpression = implode(' + ', $scoreParts);

        $sql = "
            SELECT 
                p.product_id, pd.name, p.model, p.price, p.quantity,
                ss.name AS stock_status, m.name AS manufacturer, p.manufacturer_id, pd.description,
                p.weight, p.length, p.width, p.height,
                {$scoreExpression} AS relevance_score
            FROM " . DB_PREFIX . "product p
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            LEFT JOIN " . DB_PREFIX . "manufacturer m ON p.manufacturer_id = m.manufacturer_id
            WHERE p.status = 1
              AND pd.language_id = {$languageId}
              " . ($useCanonical ? "AND " . itxchatbot_canonical_product_condition('p') : "") . "
              AND ({$matchExpression})
            ORDER BY relevance_score DESC, p.date_added DESC
            LIMIT {$limit}
        ";

        $result = $db->query($sql);
        if (!$result || $result->num_rows === 0) {
            return [];
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $row['description'] = isset($row['description'])
                ? itxchatbot_sanitize_text($row['description'], 220)
                : '';
            $rows[] = $row;
        }
        $result->free();

        return $rows;
    }
}

if (!function_exists('itxchatbot_fetch_related_products_same_category')) {
    function itxchatbot_fetch_related_products_same_category(\mysqli $db, int $productId, int $languageId, int $limit = 3, ?int $manufacturerId = null): array
    {
        if ($productId <= 0 || $languageId <= 0 || $limit <= 0) {
            return [];
        }

        $related = [];
        $seenIds = [$productId => true];

        $categoryIds = [];
        $categorySql = "
            SELECT DISTINCT category_id
            FROM " . DB_PREFIX . "product_to_category
            WHERE product_id = {$productId}
            LIMIT 5
        ";
        $categoryResult = $db->query($categorySql);
        if ($categoryResult) {
            while ($row = $categoryResult->fetch_assoc()) {
                $catId = isset($row['category_id']) ? (int)$row['category_id'] : 0;
                if ($catId > 0) {
                    $categoryIds[] = $catId;
                }
            }
            $categoryResult->free();
        }

        $fetchByCategory = static function (array $categoryIds, int $limitLeft, array &$seenIds) use ($db, $languageId) {
            $items = [];
            $unique = array_values(array_unique(array_filter($categoryIds, static function ($id) {
                return (int)$id > 0;
            })));

            if (empty($unique) || $limitLeft <= 0) {
                return $items;
            }

            $categoryList = implode(',', $unique);
            $excludeList = implode(',', array_keys($seenIds));
            $sql = "
                SELECT p.product_id, pd.name, p.model, p.price, p.quantity, ss.name AS stock_status, pd.description
                FROM " . DB_PREFIX . "product p
                JOIN " . DB_PREFIX . "product_to_category ptc ON ptc.product_id = p.product_id
                JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
                LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
                WHERE p.status = 1
                  AND pd.language_id = {$languageId}
                  AND ptc.category_id IN ({$categoryList})
                  AND p.product_id NOT IN ({$excludeList})
                  AND " . itxchatbot_canonical_product_condition('p') . "
                GROUP BY p.product_id
                ORDER BY p.date_added DESC
                LIMIT {$limitLeft}
            ";

            $result = $db->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $row['description'] = isset($row['description'])
                        ? itxchatbot_sanitize_text($row['description'], 200)
                        : '';
                    $items[] = $row;
                    $seenIds[(int)$row['product_id']] = true;
                }
                $result->free();
            } elseif ($result) {
                $result->free();
            }

            return $items;
        };

        if (!empty($categoryIds)) {
            $related = array_merge($related, $fetchByCategory($categoryIds, $limit, $seenIds));
        }

        if (count($related) < $limit) {
            if ($manufacturerId === null) {
                $manufacturerId = 0;
                $infoResult = $db->query("SELECT manufacturer_id FROM " . DB_PREFIX . "product WHERE product_id = {$productId} LIMIT 1");
                if ($infoResult && $row = $infoResult->fetch_assoc()) {
                    $manufacturerId = isset($row['manufacturer_id']) ? (int)$row['manufacturer_id'] : 0;
                }
                if ($infoResult) {
                    $infoResult->free();
                }
            }

            if ($manufacturerId > 0) {
                $remaining = $limit - count($related);
                $excludeList = implode(',', array_keys($seenIds));
                $relatedSql = "
                    SELECT p.product_id, pd.name, p.model, p.price, p.quantity, ss.name AS stock_status, pd.description
                    FROM " . DB_PREFIX . "product p
                    JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
                    LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
                    WHERE p.status = 1
                      AND pd.language_id = {$languageId}
                      AND p.manufacturer_id = {$manufacturerId}
                      AND p.product_id NOT IN ({$excludeList})
                      AND " . itxchatbot_canonical_product_condition('p') . "
                    GROUP BY p.product_id
                    ORDER BY p.date_added DESC
                    LIMIT {$remaining}
                ";

                $relatedResult = $db->query($relatedSql);
                if ($relatedResult && $relatedResult->num_rows > 0) {
                    while ($row = $relatedResult->fetch_assoc()) {
                        $row['description'] = isset($row['description'])
                            ? itxchatbot_sanitize_text($row['description'], 200)
                            : '';
                        $related[] = $row;
                        $seenIds[(int)$row['product_id']] = true;
                        if (count($related) >= $limit) {
                            break;
                        }
                    }
                    $relatedResult->free();
                } elseif ($relatedResult) {
                    $relatedResult->free();
                }
            }
        }

        return $related;
    }
}

if (!function_exists('itxchatbot_extract_request_filters')) {
    function itxchatbot_extract_request_filters($db, $message, $languageId = 1)
    {
        $budgetValue = null;
        $budgetDetails = null;
        $budgetRaw = extractBudget($message);

        if (is_array($budgetRaw) && isset($budgetRaw['amount'], $budgetRaw['currency'])) {
            $amount = (float)$budgetRaw['amount'];
            $currency = strtoupper($budgetRaw['currency']);
            if ($amount > 0 && $currency !== '') {
                $budgetDetails = [
                    'amount' => $amount,
                    'currency' => $currency,
                ];

                if ($currency === 'USD') {
                    $budgetValue = $amount;
                } else {
                    $converted = itxchatbot_convert_to_usd($amount, $currency, $db);
                    if ($converted !== null && $converted > 0) {
                        $budgetValue = $converted;
                    }
                }
            }
        } elseif (is_numeric($budgetRaw) && $budgetRaw > 0) {
            $budgetValue = (float)$budgetRaw;
            $budgetDetails = [
                'amount' => $budgetValue,
                'currency' => 'USD',
            ];
        }

        $info = extractBrandOrCategory($message);

        $brand = isset($info['brand']) && $info['brand'] !== null
            ? mb_strtolower($info['brand'], 'UTF-8')
            : null;
        $category = isset($info['category']) && $info['category'] !== null
            ? mb_strtolower($info['category'], 'UTF-8')
            : null;

        if ($category === null && function_exists('itxchatbot_resolve_category_from_message')) {
            $resolved = itxchatbot_resolve_category_from_message($message);
            if (is_string($resolved) && $resolved !== '') {
                $category = $resolved;
            }
        }

        $categoryAliasMap = function_exists('itxchatbot_category_alias_map')
            ? itxchatbot_category_alias_map()
            : [];

        $manufacturerIds = [];
        if ($brand) {
            $b = $db->real_escape_string($brand);
            $sqlBrand = "
                SELECT manufacturer_id 
                FROM " . DB_PREFIX . "manufacturer 
                WHERE LOWER(name) LIKE '%$b%'
                ORDER BY name
                LIMIT 10
            ";
            if ($resB = $db->query($sqlBrand)) {
                while ($r = $resB->fetch_assoc()) {
                    $manufacturerIds[] = (int)$r['manufacturer_id'];
                }
                $resB->free();
            }
        }

        $categoryIds = [];
        if ($category) {
            $keys = isset($categoryAliasMap[$category]) && is_array($categoryAliasMap[$category])
                ? $categoryAliasMap[$category]
                : [$category];

            $likes = [];
            foreach ($keys as $k) {
                $k = (string)$k;
                if ($k === '') {
                    continue;
                }

                $likeValue = function_exists('mb_strtolower')
                    ? mb_strtolower($k, 'UTF-8')
                    : strtolower($k);

                $likes[] = "LOWER(cd.name) LIKE '%" . $db->real_escape_string($likeValue) . "%'";
            }

            if (!empty($likes)) {
                $likeExpr = implode(' OR ', $likes);

                $sqlCat = "
                    SELECT c.category_id
                    FROM " . DB_PREFIX . "category c
                    JOIN " . DB_PREFIX . "category_description cd 
                        ON c.category_id = cd.category_id AND cd.language_id = {$languageId}
                    WHERE c.status = 1
                      AND ({$likeExpr})
                    ORDER BY c.sort_order, cd.name
                    LIMIT 10
                ";

                if ($resC = $db->query($sqlCat)) {
                    while ($r = $resC->fetch_assoc()) {
                        $categoryIds[] = (int)$r['category_id'];
                    }
                    $resC->free();
                }
            }
        }

        return [
            'budget' => $budgetValue,
            'budget_details' => $budgetDetails,
            'brand' => $brand,
            'category' => $category,
            'manufacturer_ids' => $manufacturerIds,
            'category_ids' => $categoryIds,
        ];
    }
}

if (!function_exists('itxchatbot_extract_detail_keywords')) {
    function itxchatbot_extract_detail_keywords($message)
    {
        $normalized = itxchatbot_keyword_ascii($message);
        $normalized = ' ' . $normalized . ' ';

        $mapPath = dirname(__DIR__) . '/text_utils_map.php';
        $mapData = file_exists($mapPath) ? include $mapPath : [];
        $detailIndicators = $mapData['detail_indicators'] ?? [];

        // Extra filler phrases commonly used in detail questions
        $extraStop = [
            // Vietnamese pronouns / polite fillers
            'toi',
            'tao',
            't',
            'ban',
            'cho',
            'cho toi',
            'toi muon',
            'muon',
            'xin',
            'hay',
            'vui long',
            'can',
            'hoi',
            // Request / detail phrases
            'xem',
            'xem giup',
            'cho toi biet',
            // Generic "about product" fillers
            've',
            've san pham',
            've dien thoai',
            'san pham',
            'sanpham',
            'product',
            'products',
        ];

        $detailStopPhrases = array_merge($detailIndicators, $extraStop);

        foreach ($detailStopPhrases as $phrase) {
            $phrase = is_string($phrase) ? trim($phrase) : '';
            if ($phrase === '') {
                continue;
            }
            $pattern = '/\b' . preg_quote($phrase, '/') . '\b/iu';
            $normalized = preg_replace($pattern, ' ', $normalized);
        }

        $cleanMsg = trim(preg_replace('/\s+/', ' ', $normalized));

        return $cleanMsg !== '' ? array_filter(explode(' ', $cleanMsg)) : [];
    }
}
