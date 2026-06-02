<?php

/**
 * Catalog-related context builders (products, budgets, comparisons).
 */

if (!function_exists('itxchatbot_build_category_group_context')) {
    function itxchatbot_build_category_group_context($db, $language, $languageId = 1, $maxCategories = 8, $maxProductsPerCategory = 6)
    {
        $context = [];

        $categorySql = "
            SELECT c.category_id, cd.name AS category_name,
                   p.product_id, pd.name AS product_name,
                   p.model, p.price, p.quantity,
                   ss.name AS stock_status
            FROM " . DB_PREFIX . "product_to_category pc
            JOIN " . DB_PREFIX . "product p ON pc.product_id = p.product_id
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id AND pd.language_id = {$languageId}
            JOIN " . DB_PREFIX . "category c ON pc.category_id = c.category_id AND c.status = 1
            JOIN " . DB_PREFIX . "category_description cd ON c.category_id = cd.category_id AND cd.language_id = {$languageId}
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY c.sort_order, cd.name, pd.name
            LIMIT 10
        ";

        $categoryResult = $db->query($categorySql);
        if ($categoryResult && $categoryResult->num_rows > 0) {
            $grouped = [];
            $order = [];

            while ($row = $categoryResult->fetch_assoc()) {
                $catId = (int)$row['category_id'];
                if (!isset($grouped[$catId])) {
                    if (count($order) >= $maxCategories) {
                        continue;
                    }
                    $categoryName = html_entity_decode($row['category_name'] ?? '', ENT_QUOTES, 'UTF-8');
                    $grouped[$catId] = [
                        'name' => trim($categoryName),
                        'products' => [],
                        'seen' => []
                    ];
                    $order[] = $catId;
                }

                $productId = (int)$row['product_id'];
                if (isset($grouped[$catId]['seen'][$productId])) {
                    continue;
                }

                if (count($grouped[$catId]['products']) >= $maxProductsPerCategory) {
                    continue;
                }

                $price = itxchatbot_format_price_display($row['price'], $language);
                $quantity = isset($row['quantity']) ? (int)$row['quantity'] : 0;
                $stockRaw = $row['stock_status'] ?? '';
                $stockStatus = $stockRaw !== ''
                    ? trim(html_entity_decode($stockRaw, ENT_QUOTES, 'UTF-8'))
                    : 'In Stock';
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
                $model = trim($row['model'] ?? '');
                $productName = html_entity_decode($row['product_name'] ?? '', ENT_QUOTES, 'UTF-8');

                $grouped[$catId]['products'][] = [
                    'name' => trim($productName),
                    'model' => $model,
                    'price' => $price,
                    'quantity' => $quantity,
                    'stock_status' => $stockStatus
                ];
                $grouped[$catId]['seen'][$productId] = true;
            }
            $categoryResult->free();

            if (!empty($order)) {
                $header = $language === 'vi'
                    ? 'DANH SÁCH SẢN PHẨM THEO DANH MỤC'
                    : 'PRODUCTS ORGANIZED BY CATEGORY';
                $categoryLabel = $language === 'vi' ? 'Danh mục' : 'Category';
                $stockLabel = $language === 'vi' ? 'Tồn kho' : 'Stock';

                $context[] = "=== {$header} ===";
                foreach ($order as $catId) {
                    $categoryName = $grouped[$catId]['name'] !== '' ? $grouped[$catId]['name'] : ($language === 'vi' ? 'Chưa phân loại' : 'Uncategorized');
                    $context[] = "{$categoryLabel}: {$categoryName}";
                    foreach ($grouped[$catId]['products'] as $product) {
                        $context[] = "- {$product['name']} - {$product['price']}, {$stockLabel}: {$product['quantity']} - {$product['stock_status']}";
                    }
                }
            } else {
                $context[] = $language === 'vi'
                    ? 'Không tìm thấy sản phẩm nào theo danh mục.'
                    : 'No categorized products were found.';
            }
        } else {
            $context[] = $language === 'vi'
                ? 'Không tìm thấy danh mục sản phẩm phù hợp.'
                : 'No matching product categories were found.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_new_products_context')) {
    function itxchatbot_build_new_products_context($db, $language, $languageId = 1, $months = 2, $limit = 10)
    {
        $context = [];

        $newProductsSql = "
            SELECT 
                p.product_id, pd.name, p.model, p.price, p.quantity,
                ss.name AS stock_status, p.date_added, pd.description
            FROM " . DB_PREFIX . "product p
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id AND pd.language_id = {$languageId}
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1
              AND " . itxchatbot_canonical_product_condition('p') . "
              AND p.date_added >= DATE_SUB(NOW(), INTERVAL {$months} MONTH)
            ORDER BY p.date_added DESC, p.product_id DESC
            LIMIT {$limit}
        ";

        $newProductsResult = $db->query($newProductsSql);

        if ($newProductsResult && $newProductsResult->num_rows > 0) {
            $header = $language === 'vi'
                ? 'SẢN PHẨM MỚI TRONG 2 THÁNG GẦN ĐÂY'
                : 'NEW PRODUCTS FROM THE LAST 2 MONTHS';
            $stockLabel = $language === 'vi' ? 'Tồn kho' : 'Stock';
            $descriptionLabel = $language === 'vi' ? 'Mô tả' : 'Details';

            $context[] = "=== {$header} ===";
            while ($row = $newProductsResult->fetch_assoc()) {
                $name = html_entity_decode($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
                $price = itxchatbot_format_price_display($row['price'], $language);
                $quantity = isset($row['quantity']) ? (int)$row['quantity'] : 0;
                $stockRaw = $row['stock_status'] ?? '';
                $stockStatus = $stockRaw !== ''
                    ? trim(html_entity_decode($stockRaw, ENT_QUOTES, 'UTF-8'))
                    : 'In Stock';
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
                $description = isset($row['description'])
                    ? itxchatbot_sanitize_text($row['description'], 180)
                    : '';

                $descriptionPart = $description !== '' ? " | {$descriptionLabel}: {$description}" : '';
                $context[] = "- {$name} - {$price}, {$stockLabel}: {$quantity} - {$stockStatus}{$descriptionPart}";
            }
            $newProductsResult->free();
        } else {
            $context[] = $language === 'vi'
                ? 'Không thấy sản phẩm mới nào trong hai tháng qua.'
                : 'No new products were added in the last two months.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_promotion_context')) {
    function itxchatbot_build_promotion_context($db, $language, $languageId = 1)
    {
        $context = [];

        $context[] = 'CONTEXT_FOCUS: promotion_status';

        if (!itxchatbot_is_valid_db($db)) {
            if ($language === 'en') {
                $context[] = 'PROMOTION_STATUS: Unable to read coupon data, so assume there are no active promotions to share right now.';
                $context[] = 'RESPONSE_STYLE: Thank the customer, mention no promotions available, invite them to check back soon. Keep the reply to two short sentences.';
            } else {
                $context[] = 'THONG_BAO_KHUYEN_MAI: Không truy cập được dữ liệu mã giảm giá, hãy thông báo hiện chưa có khuyến mãi nào.';
                $context[] = 'HUONG_DAN_PHAN_HOI: Cảm ơn khách, xác nhận chưa có khuyến mãi và mời quay lại hoặc theo dõi, trả lời trong 1-2 câu ngắn.';
            }

            return $context;
        }

        $couponSql = "
            SELECT coupon_id, name, code, type, discount, shipping, total, date_start, date_end
            FROM " . DB_PREFIX . "coupon
            WHERE status = 1
              AND (date_start IS NULL OR date_start <= CURDATE())
              AND (date_end IS NULL OR date_end >= CURDATE())
            ORDER BY
                (date_end IS NULL) DESC,
                date_end ASC,
                name ASC
            LIMIT 10
        ";

        $result = $db->query($couponSql);

        if (!$result || $result->num_rows === 0) {
            if ($language === 'en') {
                $context[] = 'PROMOTION_STATUS: There are currently no active promotions or coupons available.';
                $context[] = 'PRODUCT_LIST: none. Do NOT mention, list, or invent any products, categories, or prices.';
                $context[] = 'RESPONSE_STYLE: Thank the customer, confirm there are no promotions, invite them to check back soon. Keep the reply to two short sentences.';
            } else {
                $context[] = 'THONG_BAO_KHUYEN_MAI: Hiện tại chưa có chương trình khuyến mãi hoặc mã giảm giá nào.';
                $context[] = 'DANH_SACH_SAN_PHAM: không có. TUYỆT ĐỐI không liệt kê, gợi ý hay tự tạo sản phẩm, danh mục hoặc giá bán.';
                $context[] = 'HUONG_DAN_PHAN_HOI: Cảm ơn khách đã hỏi, xác nhận chưa có khuyến mãi và mời họ quay lại hoặc theo dõi, trả lời trong 1-2 câu ngắn.';
            }

            if ($result) {
                $result->free();
            }

            return $context;
        }

        $header = $language === 'vi'
            ? '=== MÃ GIẢM GIÁ ĐANG ÁP DỤNG ==='
            : '=== ACTIVE COUPON CODES ===';
        $context[] = $header;

        while ($row = $result->fetch_assoc()) {
            $name = html_entity_decode($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
            $codeRaw = trim($row['code'] ?? '');
            $type = strtoupper($row['type'] ?? '');
            $discountValue = isset($row['discount']) ? (float)$row['discount'] : 0.0;
            $shippingFlag = isset($row['shipping']) ? (int)$row['shipping'] : 0;
            $totalRequirement = isset($row['total']) ? (float)$row['total'] : 0.0;
            $dateStart = $row['date_start'] ?? '';
            $dateEnd = $row['date_end'] ?? '';
            $codeDisplay = $codeRaw !== ''
                ? $codeRaw
                : (($language === 'vi') ? 'Không có mã' : 'No code');

            if ($type === 'P') {
                $discountText = ($language === 'vi')
                    ? number_format($discountValue, 2) . '% giảm'
                    : number_format($discountValue, 2) . '% off';
            } else {
                $discountFormatted = itxchatbot_format_price_display($discountValue, $language);
                $discountText = ($language === 'vi')
                    ? $discountFormatted . ' giảm giá'
                    : $discountFormatted . ' off';
            }

            $shippingText = $shippingFlag === 1
                ? (($language === 'vi') ? 'Kèm freeship' : 'Includes free shipping')
                : (($language === 'vi') ? 'Không kèm freeship' : 'Shipping not included');

            $totalText = $totalRequirement > 0
                ? itxchatbot_format_price_display($totalRequirement, $language)
                : (($language === 'vi') ? 'Không yêu cầu tối thiểu' : 'No minimum spend');

            $startText = ($dateStart && $dateStart !== '0000-00-00')
                ? date('d/m/Y', strtotime($dateStart))
                : (($language === 'vi') ? 'Không giới hạn' : 'No limit');
            $endText = ($dateEnd && $dateEnd !== '0000-00-00')
                ? date('d/m/Y', strtotime($dateEnd))
                : (($language === 'vi') ? 'Không giới hạn' : 'No limit');

            if ($language === 'vi') {
                $context[] = "- {$name} | Mã: {$codeDisplay} | Ưu đãi: {$discountText} | Áp dụng: {$startText} - {$endText} | Đơn tối thiểu: {$totalText} | {$shippingText}";
            } else {
                $context[] = "- {$name} | Code: {$codeDisplay} | Offer: {$discountText} | Valid: {$startText} - {$endText} | Min Spend: {$totalText} | {$shippingText}";
            }
        }

        $result->free();

        if ($language === 'en') {
            $context[] = 'PROMOTION_SCOPE: Only discuss the coupon details listed above. Do NOT add product recommendations, descriptions, or speculative items.';
            $context[] = 'RESPONSE_STYLE: Thank the customer, confirm the active coupons above, and invite them to apply any code that fits. Keep the reply to 2-3 friendly sentences.';
        } else {
            $context[] = 'HUONG_DAN_PHAN_HOI: Cảm ơn khách đã hỏi, giới thiệu ngắn gọn các mã khuyến mãi ở trên và nhắc họ áp dụng nếu phù hợp. Trình bày trong 2-3 câu thân thiện.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_comparison_context')) {
    function itxchatbot_build_comparison_context($db, $message, $language, $languageId = 1)
    {
        $context = [];
        $comparisonProducts = [];
        $seenProducts = [];
        $seenNames = [];

        $targets = itxchatbot_extract_comparison_targets($message);

        $explicitTargets = [];
        if (!empty($targets)) {
            foreach ($targets as $phrase) {
                $phrase = trim($phrase);
                if ($phrase !== '') {
                    $explicitTargets[] = $phrase;
                }
            }
        }

        $comparisonType = itxchatbot_detect_comparison_type($message);
        $hasTwoExplicitTargets = count($explicitTargets) >= 2;

        $isGroupComparison = false;
        if ($hasTwoExplicitTargets) {
            $secondAscii = itxchatbot_keyword_ascii($explicitTargets[1]);
            if ($secondAscii !== '') {
                // Vietnamese pattern: "các ... khác"
                if (
                    (strpos($secondAscii, 'cac ') !== false || strpos($secondAscii, ' cac') !== false)
                    && strpos($secondAscii, 'khac') !== false
                ) {
                    $isGroupComparison = true;
                }

                // English patterns: "other/others/another ..."
                if (!$isGroupComparison) {
                    if (
                        strpos($secondAscii, 'other ') !== false
                        || strpos($secondAscii, ' other') !== false
                        || strpos($secondAscii, 'others ') !== false
                        || strpos($secondAscii, ' others') !== false
                        || strpos($secondAscii, 'another ') !== false
                        || strpos($secondAscii, ' another') !== false
                    ) {
                        $isGroupComparison = true;
                    }
                }
            }
        }

        if (!$isGroupComparison && $hasTwoExplicitTargets && $comparisonType !== null) {
            if (itxchatbot_force_group_comparison($explicitTargets, $comparisonType)) {
                $isGroupComparison = true;
            }
        }

        if ($isGroupComparison) {
            // Case: "compare X with multi models"
            $anchorPhrase = $explicitTargets[0];
            $anchorTokensRaw = preg_split('/[\s\-]+/u', $anchorPhrase);
            $anchorTokens = [];
            foreach ($anchorTokensRaw as $token) {
                $token = trim($token);
                if ($token !== '') {
                    $anchorTokens[] = $token;
                }
            }

            if (!empty($anchorTokens)) {
                $anchorStrict = itxchatbot_fetch_products_by_tokens($db, $anchorTokens, $languageId, 3, true, false);
                $anchorLoose = [];
                if (empty($anchorStrict)) {
                    $anchorLoose = itxchatbot_fetch_products_by_tokens($db, $anchorTokens, $languageId, 4, false, false);
                }
                $anchorCandidates = !empty($anchorStrict) ? $anchorStrict : $anchorLoose;

                if (!empty($anchorCandidates)) {
                    $anchor = $anchorCandidates[0];
                    $anchorNameKey = isset($anchor['name'])
                        ? mb_strtolower(trim($anchor['name']), 'UTF-8')
                        : '';
                    if ($anchorNameKey === '' || !isset($seenNames[$anchorNameKey])) {
                        $comparisonProducts[] = $anchor;
                        $seenProducts[$anchor['product_id']] = true;
                        if ($anchorNameKey !== '') {
                            $seenNames[$anchorNameKey] = true;
                        }
                    }

                    $groupTokens = [];
                    foreach ($anchorTokens as $t) {
                        $t = trim($t);
                        if ($t === '') {
                            continue;
                        }

                        if (preg_match('/\d/', $t)) {
                            continue;
                        }
                        $groupTokens[] = $t;
                    }

                    if (empty($groupTokens)) {
                        $groupTokens = $anchorTokens;
                    }

                    $groupLimit = 32;
                    $groupMatches = itxchatbot_fetch_products_by_tokens($db, $groupTokens, $languageId, $groupLimit, false, false);

                    // Build candidate list based on comparison type (phone, laptop, headphone, camera, ...).
                    $candidates = [];
                    foreach ($groupMatches as $row) {
                        if (isset($seenProducts[$row['product_id']])) {
                            continue;
                        }

                        $name = isset($row['name']) ? (string)$row['name'] : '';
                        $nameKey = $name !== ''
                            ? mb_strtolower(trim($name), 'UTF-8')
                            : '';

                        if ($nameKey === '' || isset($seenNames[$nameKey])) {
                            continue;
                        }

                        // Use combined name + description text to detect broad type
                        $rawText = $name . ' ' . ($row['description'] ?? '');
                        $asciiText = itxchatbot_keyword_ascii($rawText);
                        if ($asciiText === '') {
                            continue;
                        }
                        $lowerAsciiName = strtolower($asciiText);

                        $include = true;

                        // First, ensure the row matches the same broad type (phone, camera, laptop, ...)
                        // as the comparison request, so that phones with "camera" in their description
                        // are not pulled into a camera-only comparison, v.v.
                        $rowType = itxchatbot_detect_comparison_type($rawText);
                        if ($comparisonType !== null && $rowType !== null && $rowType !== $comparisonType) {
                            $include = false;
                        }
                        if ($include && $comparisonType === 'phone') {
                            // Exclude obvious non-phone categories for phone comparison
                            if (
                                strpos($lowerAsciiName, 'laptop') !== false ||
                                strpos($lowerAsciiName, 'notebook') !== false ||
                                strpos($lowerAsciiName, 'macbook') !== false ||
                                strpos($lowerAsciiName, 'tablet') !== false ||
                                strpos($lowerAsciiName, 'tab ') !== false ||
                                strpos($lowerAsciiName, 'tai nghe') !== false ||
                                strpos($lowerAsciiName, 'headphone') !== false ||
                                strpos($lowerAsciiName, 'earbud') !== false ||
                                strpos($lowerAsciiName, 'earphone') !== false ||
                                strpos($lowerAsciiName, 'camera') !== false ||
                                strpos($lowerAsciiName, 'may anh') !== false
                            ) {
                                $include = false;
                            }
                        } elseif ($include && $comparisonType === 'laptop') {
                            if (
                                strpos($lowerAsciiName, 'laptop') === false &&
                                strpos($lowerAsciiName, 'notebook') === false &&
                                strpos($lowerAsciiName, 'macbook') === false &&
                                strpos($lowerAsciiName, 'may tinh xach tay') === false
                            ) {
                                $include = false;
                            }
                        } elseif ($include && $comparisonType === 'headphone') {
                            if (
                                strpos($lowerAsciiName, 'tai nghe') === false &&
                                strpos($lowerAsciiName, 'headphone') === false &&
                                strpos($lowerAsciiName, 'headphones') === false &&
                                strpos($lowerAsciiName, 'earbud') === false &&
                                strpos($lowerAsciiName, 'earbuds') === false &&
                                strpos($lowerAsciiName, 'earphone') === false &&
                                strpos($lowerAsciiName, 'earphones') === false
                            ) {
                                $include = false;
                            }
                        } elseif ($include && $comparisonType === 'camera') {
                            if (
                                strpos($lowerAsciiName, 'camera') === false &&
                                strpos($lowerAsciiName, 'may anh') === false &&
                                strpos($lowerAsciiName, 'dslr') === false &&
                                strpos($lowerAsciiName, 'mirrorless') === false
                            ) {
                                $include = false;
                            }
                        } elseif ($include && $comparisonType === 'tablet') {
                            if (
                                strpos($lowerAsciiName, 'tablet') === false &&
                                strpos($lowerAsciiName, 'tab ') === false &&
                                strpos($lowerAsciiName, 'ipad') === false &&
                                strpos($lowerAsciiName, 'may tinh bang') === false
                            ) {
                                $include = false;
                            }
                        }

                        if (!$include) {
                            continue;
                        }

                        $candidates[] = $row;
                    }

                    if (!empty($candidates)) {
                        shuffle($candidates);

                        foreach ($candidates as $row) {
                            if (count($comparisonProducts) >= 5) {
                                break;
                            }

                            $name = isset($row['name']) ? (string)$row['name'] : '';
                            $nameKey = $name !== ''
                                ? mb_strtolower(trim($name), 'UTF-8')
                                : '';

                            if (isset($seenProducts[$row['product_id']])) {
                                continue;
                            }
                            if ($nameKey !== '' && isset($seenNames[$nameKey])) {
                                continue;
                            }

                            $comparisonProducts[] = $row;
                            $seenProducts[$row['product_id']] = true;
                            if ($nameKey !== '') {
                                $seenNames[$nameKey] = true;
                            }
                        }
                    }
                }
            }
        } elseif ($hasTwoExplicitTargets) {
            foreach ($explicitTargets as $phrase) {
                $tokens = preg_split('/[\s\-]+/u', $phrase);
                $cleanTokens = [];
                foreach ($tokens as $token) {
                    $token = trim($token);
                    if ($token !== '') {
                        $cleanTokens[] = $token;
                    }
                }

                if (empty($cleanTokens)) {
                    continue;
                }

                $strictMatches = itxchatbot_fetch_products_by_tokens($db, $cleanTokens, $languageId, 3, true, false);

                $candidates = !empty($strictMatches) ? $strictMatches : [];

                foreach ($candidates as $row) {
                    if (isset($seenProducts[$row['product_id']])) {
                        continue;
                    }
                    $nameKey = isset($row['name'])
                        ? mb_strtolower(trim($row['name']), 'UTF-8')
                        : '';
                    if ($nameKey !== '' && isset($seenNames[$nameKey])) {
                        continue;
                    }
                    $comparisonProducts[] = $row;
                    $seenProducts[$row['product_id']] = true;
                    if ($nameKey !== '') {
                        $seenNames[$nameKey] = true;
                    }
                    break;
                }

                if (count($comparisonProducts) >= 2) {
                    break;
                }
            }
        } else {
            if (!empty($targets)) {
                foreach ($targets as $phrase) {
                    $tokens = preg_split('/[\s\-]+/u', $phrase);
                    $cleanTokens = [];
                    foreach ($tokens as $token) {
                        $token = trim($token);
                        if ($token !== '') {
                            $cleanTokens[] = $token;
                        }
                    }

                    if (empty($cleanTokens)) {
                        continue;
                    }

                    $matches = itxchatbot_fetch_products_by_tokens($db, $cleanTokens, $languageId, 4, false, false);
                    foreach ($matches as $row) {
                        if (isset($seenProducts[$row['product_id']])) {
                            continue;
                        }
                        $nameKey = isset($row['name'])
                            ? mb_strtolower(trim($row['name']), 'UTF-8')
                            : '';
                        if ($nameKey !== '' && isset($seenNames[$nameKey])) {
                            continue;
                        }
                        $comparisonProducts[] = $row;
                        $seenProducts[$row['product_id']] = true;
                        if ($nameKey !== '') {
                            $seenNames[$nameKey] = true;
                        }
                        if (count($comparisonProducts) >= 2) {
                            break 2;
                        }
                    }
                }
            }

            if (count($comparisonProducts) < 2) {
                $keywordsRaw = itxchatbot_extract_keywords($message);
                $comparisonStopWords = ['so', 'sanh', 'so sanh', 'compare', 'comparing', 'vs', 'versus', 'voi', 'vo', 'va', 'and', 'between', 'giua', 'difference', 'khac', 'khac biet', 'doi', 'chieu'];

                $keywordMap = [];

                foreach ($keywordsRaw as $kw) {
                    $normalizedKw = itxchatbot_normalize_text($kw);
                    if ($normalizedKw === '' || strlen($normalizedKw) < 2) {
                        continue;
                    }
                    if (in_array($normalizedKw, $comparisonStopWords, true)) {
                        continue;
                    }
                    $keywordMap[$normalizedKw] = $kw;
                }

                if (!empty($keywordMap)) {
                    $keywordTokens = array_keys($keywordMap);
                    $keywordMatches = itxchatbot_fetch_products_by_tokens($db, $keywordTokens, $languageId, 6, false, false);

                    foreach ($keywordMatches as $row) {
                        if (isset($seenProducts[$row['product_id']])) {
                            continue;
                        }
                        $nameKey = isset($row['name'])
                            ? mb_strtolower(trim($row['name']), 'UTF-8')
                            : '';
                        if ($nameKey !== '' && isset($seenNames[$nameKey])) {
                            continue;
                        }
                        $comparisonProducts[] = $row;
                        $seenProducts[$row['product_id']] = true;
                        if ($nameKey !== '') {
                            $seenNames[$nameKey] = true;
                        }
                        if (count($comparisonProducts) >= 2) {
                            break;
                        }
                    }
                }
            }
        }

        $productCount = count($comparisonProducts);
        if ($productCount === 0) {
            $context[] = $language === 'vi'
                ? 'Không tìm thấy sản phẩm phù hợp để so sánh.'
                : 'Comparison request detected but matching products were not found.';
            return $context;
        }

        $context[] = $language === 'vi'
            ? '=== SO SÁNH SẢN PHẨM ==='
            : '=== PRODUCT COMPARISON ===';

        $labelsEn = ['Product A', 'Product B'];
        $labelsVi = ['Sản phẩm A', 'Sản phẩm B'];

        $comparisonTextLabels = itxchatbot_context_labels($language);

        foreach ($comparisonProducts as $index => $product) {
            $label = $language === 'vi'
                ? ($labelsVi[$index] ?? "Sản phẩm " . chr(65 + $index))
                : ($labelsEn[$index] ?? "Product " . chr(65 + $index));

            $priceDisplay = itxchatbot_format_price_display($product['price'], $language);
            $quantity = isset($product['quantity']) ? (int)$product['quantity'] : 0;
            $stockStatus = !empty($product['stock_status'])
                ? $product['stock_status']
                : ($language === 'vi' ? 'Còn hàng' : 'In Stock');
            $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
            $brandInfo = !empty($product['manufacturer'])
                ? ' | ' . $comparisonTextLabels['brand'] . ': ' . $product['manufacturer']
                : '';
            $weightInfo = (!empty($product['weight']) && (float)$product['weight'] > 0)
                ? ' | ' . $comparisonTextLabels['weight'] . ': ' . round((float)$product['weight'], 2) . ' kg'
                : '';
            $dimensionInfo = '';
            if (
                (!empty($product['length']) && (float)$product['length'] > 0) ||
                (!empty($product['width']) && (float)$product['width'] > 0) ||
                (!empty($product['height']) && (float)$product['height'] > 0)
            ) {
                $length = round((float)$product['length'], 2);
                $width  = round((float)$product['width'], 2);
                $height = round((float)$product['height'], 2);
                $dimensionInfo = " | " . $comparisonTextLabels['size'] . ": {$length} x {$width} x {$height} cm";
            }

            $context[] = "{$label}: {$product['name']} (" . $comparisonTextLabels['price'] . ": {$priceDisplay}, " . $comparisonTextLabels['stock'] . ": {$quantity} - {$stockStatus}{$brandInfo}{$weightInfo}{$dimensionInfo})";

            if (!empty($product['description'])) {
                $descLabel = $comparisonTextLabels['description'];
                $context[] = "{$label} {$descLabel}: {$product['description']}";
            }
        }

        if ($productCount >= 2) {
            $priceDiff = abs((float)($comparisonProducts[0]['price'] ?? 0) - (float)($comparisonProducts[1]['price'] ?? 0));
            if ($priceDiff > 0) {
                $higherName = ((float)($comparisonProducts[0]['price'] ?? 0) >= (float)($comparisonProducts[1]['price'] ?? 0))
                    ? $comparisonProducts[0]['name']
                    : $comparisonProducts[1]['name'];
                $context[] = $language === 'vi'
                    ? "Chênh lệch giá: {$higherName} cao hơn $" . number_format($priceDiff, 2) . "."
                    : "Price difference: {$higherName} is $" . number_format($priceDiff, 2) . " more expensive.";
            }

            $stockDiff = abs((int)($comparisonProducts[0]['quantity'] ?? 0) - (int)($comparisonProducts[1]['quantity'] ?? 0));
            if ($stockDiff > 0) {
                $higherStock = ((int)($comparisonProducts[0]['quantity'] ?? 0) >= (int)($comparisonProducts[1]['quantity'] ?? 0))
                    ? $comparisonProducts[0]['name']
                    : $comparisonProducts[1]['name'];
                $context[] = $language === 'vi'
                    ? "{$higherStock} hiện có tồn kho cao hơn."
                    : "Stock difference: {$higherStock} currently has higher inventory.";
            }
        } else {
            $context[] = $language === 'vi'
                ? 'Chúng tôi chỉ tìm thấy một sản phẩm khớp với yêu cầu, không đủ dữ liệu để so sánh hai chiều.'
                : 'Only one matching product was found; unable to build a two-sided comparison.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_availability_context')) {
    function itxchatbot_build_availability_context($db, $message, $language, $languageId = 1)
    {
        $languageId = $languageId > 0 ? $languageId : itxchatbot_get_default_language_id($db);
        $availabilityLabels = itxchatbot_context_labels($language);

        // Prefer product-like tokens and avoid filler words such as "co/ko"
        $keywords = itxchatbot_extract_detail_keywords($message);
        if (empty($keywords)) {
            $keywords = itxchatbot_extract_keywords($message);
        }

        $throwawayTokens = ['co', 'con', 'khong', 'ko', 'k', 'hang', 'ban', 'mua', 'het', 'stock', 'available'];
        $cleanTokens = [];
        foreach ($keywords as $token) {
            $ascii = itxchatbot_keyword_ascii($token);
            $candidate = $ascii !== '' ? $ascii : $token;
            $candidate = trim($candidate);
            if ($candidate === '') {
                continue;
            }
            if (strlen($candidate) < 2) {
                continue;
            }
            if (in_array($candidate, $throwawayTokens, true)) {
                continue;
            }
            $cleanTokens[] = $candidate;
        }

        if (empty($cleanTokens)) {
            return [
                itxchatbot_language_instruction($language, 'availability_not_found')
            ];
        }

        // Try strict match (all tokens) first; only fall back to loose OR matching if nothing is found.
        $matches = itxchatbot_fetch_products_by_tokens($db, $cleanTokens, $languageId, 3, true);
        if (empty($matches)) {
            $matches = itxchatbot_fetch_products_by_tokens($db, $cleanTokens, $languageId, 3, false);
        }

        if (empty($matches)) {
            return [
                $language === 'vi'
                    ? 'Khong tim thay san pham ban hoi. Ban muon noi chuyen voi nhan vien ho tro khong?'
                    : 'I could not find that item in our catalog. Would you like to chat with a support agent?'
            ];
        }

        $row = $matches[0];
        $context = [];

        $header = $language === 'vi'
            ? '=== TINH TRANG SAN PHAM ==='
            : '=== PRODUCT AVAILABILITY ===';
        $context[] = $header;

        $price = itxchatbot_format_price_display($row['price'], $language);
        $qty   = isset($row['quantity']) ? (int)$row['quantity'] : 0;
        $stockStatusRaw = $row['stock_status'] ?? '';
        $stockStatus = $stockStatusRaw !== '' ? $stockStatusRaw : ($language === 'vi' ? 'Con hang' : 'In Stock');
        $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;

        $context[] = "{$row['name']} ({$availabilityLabels['price']}: {$price}, {$availabilityLabels['stock']}: {$qty} - {$stockStatus})";

        $primaryDesc = isset($row['description'])
            ? itxchatbot_sanitize_text($row['description'], 200)
            : '';
        if ($primaryDesc !== '') {
            $context[] = "{$availabilityLabels['product_description']}: {$primaryDesc}";
        }

        $availabilityNote = $qty > 0
            ? ($language === 'vi'
                ? 'AVAILABILITY_NOTE: San pham dang con trong kho.'
                : 'AVAILABILITY_NOTE: Item is currently in stock.')
            : ($language === 'vi'
                ? 'AVAILABILITY_NOTE: San pham tam het hang.'
                : 'AVAILABILITY_NOTE: Item is currently out of stock.');
        $context[] = $availabilityNote;

        $primaryId = isset($row['product_id']) ? (int)$row['product_id'] : 0;
        $manufacturerId = isset($row['manufacturer_id']) ? (int)$row['manufacturer_id'] : null;
        $related = itxchatbot_fetch_related_products_same_category(
            $db,
            $primaryId,
            $languageId,
            3,
            $manufacturerId
        );

        $seenRelated = [];
        foreach ($related as $item) {
            $seenRelated[(int)$item['product_id']] = true;
        }

        if (count($related) < 3 && count($matches) > 1) {
            foreach ($matches as $idx => $candidate) {
                if ($idx == 0) {
                    continue;
                }
                if (count($related) >= 3) {
                    break;
                }
                $candidateId = isset($candidate['product_id']) ? (int)$candidate['product_id'] : 0;
                if ($candidateId <= 0 || isset($seenRelated[$candidateId])) {
                    continue;
                }
                $candidate['description'] = isset($candidate['description'])
                    ? itxchatbot_sanitize_text($candidate['description'], 200)
                    : '';
                $related[] = $candidate;
                $seenRelated[$candidateId] = true;
            }
        }

        if (!empty($related)) {
            $context[] = $language === 'vi'
                ? '=== GOI Y THEM 3 SAN PHAM CUNG LOAI ==='
                : '=== SIMILAR PRODUCTS IN SAME CATEGORY ===';

            foreach ($related as $item) {
                $priceRel = itxchatbot_format_price_display($item['price'], $language);
                $qtyRel = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                $stockRelRaw = $item['stock_status'] ?? '';
                $stockRel = $stockRelRaw !== '' ? $stockRelRaw : ($language === 'vi' ? 'Con hang' : 'In Stock');
                $stockRel = itxchatbot_localize_stock_status($stockRel, $language) ?: $stockRel;

                $context[] = "{$item['name']} ({$availabilityLabels['price']}: {$priceRel}, {$availabilityLabels['stock']}: {$qtyRel} - {$stockRel})";
                if (!empty($item['description'])) {
                    $context[] = "{$availabilityLabels['product_description']}: {$item['description']}";
                }
            }
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_detail_context')) {
    function itxchatbot_build_detail_context($db, $message, $language, $languageId = 1)
    {
        $context = [];
        $detailLabels = itxchatbot_context_labels($language);

        $cleanMsg = mb_strtolower($message, 'UTF-8');
        $cleanMsg = preg_replace(
            '/\b(tôi|tao|t|muốn|xem|thông tin|chi tiết|về|spec|mã|sản phẩm|cho tôi biết|xin|hãy|vui lòng|cần|tôi muốn|hỏi)\b/iu',
            '',
            $cleanMsg
        );
        $cleanMsg = trim(preg_replace('/\s+/', ' ', $cleanMsg));

        $keywords = itxchatbot_extract_detail_keywords($message);

        if (empty($keywords)) {
            $context[] = $language === 'vi'
                ? 'Không thể xác định sản phẩm bạn muốn xem chi tiết.'
                : 'The product you want to view details cannot be identified.';
            return $context;
        }

        // Build a relevance-scored search that prefers matches in name/model
        $cleanTokens = [];
        foreach ($keywords as $token) {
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
            $context[] = $language === 'vi'
                ? 'Không thể xác định sản phẩm bạn muốn xem chi tiết.'
                : 'The product you want to view details cannot be identified.';
            return $context;
        }

        $matchClauses = [];
        $scoreParts = [];
        foreach ($cleanTokens as $token) {
            $escaped = $db->real_escape_string($token);
            $matchClauses[] = "(pd.name COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%'"
                . " OR p.model COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%'"
                . " OR pd.description COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%')";

            $scoreParts[] = "(CASE WHEN pd.name COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 3 ELSE 0 END"
                . " + CASE WHEN p.model COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 3 ELSE 0 END"
                . " + CASE WHEN pd.description COLLATE utf8mb4_unicode_ci LIKE '%{$escaped}%' THEN 1 ELSE 0 END)";
        }

        $matchExpression = implode(' AND ', $matchClauses);
        $scoreExpression = implode(' + ', $scoreParts);

        $sql = "
            SELECT 
                p.product_id, p.model, p.price, p.quantity, p.manufacturer_id, pd.name, pd.description, 
                ss.name AS stock_status, p.weight, p.length, p.width, p.height, p.date_added,
                {$scoreExpression} AS relevance_score
            FROM " . DB_PREFIX . "product p
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1 AND pd.language_id = {$languageId}
              AND ({$matchExpression})
            ORDER BY relevance_score DESC, p.date_added DESC
            LIMIT 1
        ";

        $rs = $db->query($sql);
        if ($rs && $row = $rs->fetch_assoc()) {
            $desc = itxchatbot_sanitize_text($row['description'], 400);
            $price = itxchatbot_format_price_display($row['price'], $language);
            $stockStatus = !empty($row['stock_status']) ? $row['stock_status'] : ($language === 'vi' ? 'Con hang' : 'In Stock');
            $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
            $qty = (int)$row['quantity'];
            $weight = "";
            if (!empty($row['weight']) && $row['weight'] > 0) {
                $weightValue = round((float)$row['weight'], 2);
                $weight = " | " . $detailLabels['weight'] . ": {$weightValue} kg";
            }

            $dimensions = "";
            if (!empty($row['length']) || !empty($row['width']) || !empty($row['height'])) {
                $length = round((float)$row['length'], 2);
                $width  = round((float)$row['width'], 2);
                $height = round((float)$row['height'], 2);
                $dimensions = " | " . $detailLabels['size'] . ": {$length} x {$width} x {$height} cm";
            }
            $dateAddedLabel = $language === 'vi' ? 'Ngay them' : 'Added';
            $dateAdded = !empty($row['date_added']) ? " | {$dateAddedLabel}: " . date('M d, Y', strtotime($row['date_added'])) : "";

            $header = $language === 'vi' ? '=== CHI TIET SAN PHAM ===' : '=== PRODUCT DETAIL ===';
            $context[] = $header;
            $context[] = "{$row['name']} (" . $detailLabels['price'] . ": {$price}, " . $detailLabels['stock'] . ": {$qty} - {$stockStatus}{$weight}{$dimensions}{$dateAdded})";
            if (!empty($desc)) {
                $descLabel = $detailLabels['product_description'];
                $context[] = "{$descLabel}: {$desc}";
            }

            $primaryId = isset($row['product_id']) ? (int)$row['product_id'] : 0;
            $manufacturerId = isset($row['manufacturer_id']) ? (int)$row['manufacturer_id'] : null;
            $related = itxchatbot_fetch_related_products_same_category(
                $db,
                $primaryId,
                $languageId,
                3,
                $manufacturerId
            );

            if (!empty($related)) {
                $context[] = $language === 'vi'
                    ? '=== GOI Y THEM 3 SAN PHAM CUNG LOAI ==='
                    : '=== SIMILAR PRODUCTS IN SAME CATEGORY ===';

                foreach ($related as $item) {
                    $relPrice = itxchatbot_format_price_display($item['price'], $language);
                    $relQty = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                    $relStockRaw = $item['stock_status'] ?? '';
                    $relStock = $relStockRaw !== '' ? $relStockRaw : ($language === 'vi' ? 'Con hang' : 'In Stock');
                    $relStock = itxchatbot_localize_stock_status($relStock, $language) ?: $relStock;

                    $context[] = "{$item['name']} (" . $detailLabels['price'] . ": {$relPrice}, " . $detailLabels['stock'] . ": {$relQty} - {$relStock})";
                    if (!empty($item['description'])) {
                        $descLabel = $detailLabels['product_description'];
                        $context[] = "{$descLabel}: {$item['description']}";
                    }
                }
            }
        } else {
            $context[] = $language === 'vi'
                ? 'Khong tim thay thong tin chi tiet cho san pham ban yeu cau.'
                : 'No detailed information was found for the product you requested.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_list_context')) {
    function itxchatbot_build_list_context($db, array $filters, $language, $languageId = 1)
    {
        $context = [];
        $brand = $filters['brand'];
        $category = $filters['category'];
        $categoryIds = $filters['category_ids'];
        $manufacturerIds = $filters['manufacturer_ids'] ?? [];
        $listLabels = itxchatbot_context_labels($language);

        if (!empty($manufacturerIds)) {
            $ids = array_map('intval', $manufacturerIds);
            $wheres[] = " p.manufacturer_id IN (" . implode(',', $ids) . ") ";
        } elseif ($brand) {
            $b = $db->real_escape_string($brand);
            $wheres[] = "(
                LOWER(pd.name) LIKE '%$b%' 
                OR LOWER(p.model) LIKE '%$b%' 
                OR LOWER(pd.description) LIKE '%$b%' 
                OR LOWER(pd.meta_keyword) LIKE '%$b%'
            )";
        }

        $wheres   = ["p.status = 1", "pd.language_id = {$languageId}", itxchatbot_canonical_product_condition('p')];
        $joins    = [];
        $groupBy  = " GROUP BY p.product_id ";
        $hasBudgetFilter = array_key_exists('budget', $filters) && $filters['budget'] !== null;
        // Randomize ordering unless the shopper specified a budget, then keep predictable price sorting
        $orderBy  = $hasBudgetFilter
            ? " ORDER BY p.price ASC, pd.name "
            : " ORDER BY RAND() ";
        $limit    = " LIMIT 10 ";

        if ($brand) {
            $b = $db->real_escape_string($brand);
            $wheres[] = "(
                LOWER(pd.name) LIKE '%$b%' 
                OR LOWER(p.model) LIKE '%$b%' 
                OR LOWER(pd.description) LIKE '%$b%' 
                OR LOWER(pd.meta_keyword) LIKE '%$b%'
            )";
        }

        if (!empty($categoryIds)) {
            $joins[]  = " JOIN " . DB_PREFIX . "product_to_category ptc ON ptc.product_id = p.product_id ";
            $wheres[] = " ptc.category_id IN (" . implode(',', $categoryIds) . ") ";
        } elseif ($category) {
            $c = $db->real_escape_string($category);
            $wheres[] = "(
            LOWER(pd.name) LIKE '%$c%'
            OR LOWER(pd.description) LIKE '%$c%'
            OR LOWER(pd.meta_keyword) LIKE '%$c%'
        )";
        }

        $sql = "
            SELECT 
                p.product_id, pd.name, p.model, p.price, p.quantity, ss.name AS stock_status, p.date_added, pd.description
            FROM " . DB_PREFIX . "product p
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $wheres) . "
            $groupBy
            $orderBy
            $limit
        ";

        $rs = $db->query($sql);
        if ($rs && $rs->num_rows > 0) {
            $header = $language === 'vi'
                ? '=== SẢN PHẨM ĐANG CÓ TRONG CỬA HÀNG ==='
                : '=== PRODUCTS AVAILABLE IN STORE ===';
            $context[] = $header;
            $styleHint = $language === 'vi'
                ? 'STYLE_HINT: Viết câu trả lời bằng tiếng Việt với độ dài tương đương bản tiếng Anh: mở đầu bằng lời xác nhận thân thiện, mô tả từng sản phẩm bằng ít nhất bốn câu đầy đủ (câu 1 nêu điểm nổi bật/thông số chính, câu 2 3 4 giải thích lợi ích thực tế hoặc nhóm khách phù hợp) và chỉ hiển thị giá bằng đồng Việt Nam (ví dụ: "≈ 26.329.000 đồng") trong cùng đoạn. Có thể dùng gạch đầu dòng dạng "-" nhưng mỗi gạch phải là một đoạn ngắn gồm 2 câu nối tiếp, rồi kết thúc bằng phần tóm tắt kèm lời mời hỗ trợ thêm. (English reminder: respond in Vietnamese, keep two-sentence highlights per product, show prices only in VND, wrap with a recap and offer to help.)'
                : 'STYLE_HINT: Start with a warm acknowledgement of the request, describe each phone with four flowing sentences (first spotlights a key trait, second explains the benefit or ideal user; dash bullets are fine), then wrap with a brief recap plus an offer to help further.';
            $context[] = $styleHint;
            while ($row = $rs->fetch_assoc()) {
                $price = itxchatbot_format_price_display($row['price'], $language);
                $qty = (int)$row['quantity'];
                $stock = !empty($row['stock_status']) ? $row['stock_status'] : ($language === 'vi' ? 'Còn hàng' : 'In Stock');
                $stock = itxchatbot_localize_stock_status($stock, $language) ?: $stock;
                $context[] = "{$row['name']} ({$listLabels['price']}: {$price}, {$listLabels['stock']}: {$qty} - {$stock})";

                $desc = isset($row['description'])
                    ? itxchatbot_sanitize_text($row['description'], 220)
                    : '';

                if ($desc !== '') {
                    $descLabel = $listLabels['product_description'];
                    $context[] = "{$descLabel}: {$desc}";
                }
            }
            $rs->free();
        } else {
            $brandPart = $brand ? ($language === 'vi' ? " của hãng {$brand}" : " of the {$brand}") : '';
            $categoryPart = $category ? ($language === 'vi' ? " thuộc loại {$category}" : " belong to the category {$category}") : '';
            $context[] = $language === 'vi'
                ? "Không tìm thấy sản phẩm{$brandPart}{$categoryPart} đang có trong cửa hàng."
                : "No products found{$brandPart}{$categoryPart} available in store.";
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_inventory_overview_context')) {
    function itxchatbot_build_inventory_overview_context($db, $language, $languageId = 1, $limit = 20)
    {
        $context = [];
        $limit = (int)$limit;
        if ($limit <= 0) {
            $limit = 20;
        }

        $sql = "
            SELECT 
                p.product_id, pd.name, p.model, p.price, p.quantity, ss.name AS stock_status, pd.description
            FROM " . DB_PREFIX . "product p
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1
              AND pd.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY RAND()
            LIMIT {$limit}
        ";

        $result = $db->query($sql);
        if ($result && $result->num_rows > 0) {
            $labels = itxchatbot_context_labels($language);
            $header = $language === 'vi'
                ? '=== SAN PHAM NGAU NHIEN DANG BAN ==='
                : '=== RANDOM PRODUCTS CURRENTLY IN STORE ===';
            $styleHint = $language === 'vi'
                ? 'STYLE_HINT: Nhac rang day la 20 san pham ngau nhien dang co, to diem do dang cac mat hang va ket thuc bang loi moi ho tro them.'
                : 'STYLE_HINT: Mention this is a quick look at 20 random items we carry, emphasize the range, then close by inviting the shopper to explore any of them.';

            $context[] = $header;
            $context[] = $styleHint;

            while ($row = $result->fetch_assoc()) {
                $name = html_entity_decode($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
                $price = itxchatbot_format_price_display($row['price'], $language);
                $qty = isset($row['quantity']) ? (int)$row['quantity'] : 0;

                $stockRaw = $row['stock_status'] ?? '';
                $stockStatus = $stockRaw !== ''
                    ? trim(html_entity_decode($stockRaw, ENT_QUOTES, 'UTF-8'))
                    : ($language === 'vi' ? 'Con hang' : 'In Stock');
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;

                $context[] = "{$name} ({$labels['price']}: {$price}, {$labels['stock']}: {$qty} - {$stockStatus})";

                $description = isset($row['description'])
                    ? itxchatbot_sanitize_text($row['description'], 160)
                    : '';

                if ($description !== '') {
                    $descLabel = $labels['product_description'];
                    $context[] = "{$descLabel}: {$description}";
                }
            }
            $result->free();
        } else {
            if ($result) {
                $result->free();
            }

            $context[] = $language === 'vi'
                ? 'Chua co danh sach san pham de chia se ngay bay gio.'
                : 'No product list is available to share right now.';
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_budget_context')) {
    function itxchatbot_build_budget_context($db, array $filters, $language, $languageId = 1)
    {
        $context = [];
        $budget = $filters['budget'];
        if ($budget === null) {
            return $context;
        }

        $budgetDetails = $filters['budget_details'] ?? null;
        $budgetCurrency = null;
        if ($budgetDetails && !empty($budgetDetails['currency'])) {
            $budgetCurrency = strtoupper($budgetDetails['currency']);
        }
        $storeCurrencyCode = itxchatbot_get_store_default_currency($db);
        $shouldShowEquivalentPrice = $budgetCurrency !== null && $budgetCurrency !== $storeCurrencyCode;
        $headerAmount = $budgetDetails
            ? itxchatbot_format_currency_amount($budgetDetails['amount'], $budgetDetails['currency'], $db, $language)
            : '$' . number_format((float)$budget, 2);
        $budgetSummary = itxchatbot_format_budget_display($budgetDetails, $language, $db);

        if ($budgetSummary !== null) {
            $context[] = $budgetSummary;
        }

        $brand = $filters['brand'];
        $category = $filters['category'];
        $manufacturerIds = $filters['manufacturer_ids'];
        $categoryIds = $filters['category_ids'];

        $wheres   = ["p.status = 1", "pd.language_id = {$languageId}", itxchatbot_canonical_product_condition('p'), "p.price <= " . (float)$budget];
        $joins    = [];
        $groupBy  = " GROUP BY p.product_id ";
        $orderBy  = " ORDER BY p.price ASC, pd.name ";
        $limit    = " LIMIT 10 ";
        $budgetLabels = itxchatbot_context_labels($language);

        if (!empty($manufacturerIds) && count($manufacturerIds) > 1) {
            $wheres[] = "p.manufacturer_id IN (" . implode(',', $manufacturerIds) . ")";
        } elseif ($brand) {
            $b = $db->real_escape_string($brand);
            $wheres[] = "(
                LOWER(pd.name) LIKE '%$b%' 
                OR LOWER(p.model) LIKE '%$b%' 
                OR LOWER(pd.description) LIKE '%$b%'
                OR LOWER(pd.meta_title) LIKE '%$b%'
                OR LOWER(pd.meta_keyword) LIKE '%$b%'
            )";
        }

        if (!empty($categoryIds)) {
            $joins[]  = " JOIN " . DB_PREFIX . "product_to_category ptc ON ptc.product_id = p.product_id ";
            $wheres[] = " ptc.category_id IN (" . implode(',', $categoryIds) . ") ";
        } elseif ($category) {
            $c = $db->real_escape_string($category);
            $wheres[] = "(
                LOWER(pd.name) LIKE '%$c%' OR LOWER(pd.description) LIKE '%$c%' OR LOWER(pd.meta_keyword) LIKE '%$c%'
            )";
        }

        $sql = "
            SELECT 
                p.product_id, pd.name, p.model, p.price, p.quantity, pd.description
            FROM " . DB_PREFIX . "product p
            JOIN " . DB_PREFIX . "product_description pd 
                 ON p.product_id = pd.product_id
            " . implode(' ', $joins) . "
            WHERE " . implode(' AND ', $wheres) . "
            $groupBy
            $orderBy
            $limit
        ";

        $rs = $db->query($sql);
        if ($rs && $rs->num_rows > 0) {
            $header = $language === 'vi'
                ? "=== SẢN PHẨM THEO NGÂN SÁCH (TỐI ĐA {$headerAmount}) ==="
                : "=== PRODUCTS WITHIN YOUR BUDGET ({$headerAmount}) ===";
            $context[] = $header;
            while ($row = $rs->fetch_assoc()) {
                $priceValue = isset($row['price']) ? (float)$row['price'] : 0.0;
                $priceBaseDisplay = itxchatbot_format_currency_amount($priceValue, $storeCurrencyCode, $db, $language);

                $price = $priceBaseDisplay;
                if ($shouldShowEquivalentPrice && $priceValue > 0) {
                    $convertedPrice = itxchatbot_convert_currency(
                        $priceValue,
                        $storeCurrencyCode,
                        $budgetCurrency,
                        $db
                    );
                    if ($convertedPrice !== null && $convertedPrice > 0) {
                        $equivalentDisplay = itxchatbot_format_currency_amount(
                            $convertedPrice,
                            $budgetCurrency,
                            $db,
                            $language
                        );
                        $price .= " (≈ {$equivalentDisplay})";
                    }
                }
                $qty   = (int)($row['quantity'] ?? 0);
                $context[] = "{$row['name']} - {$budgetLabels['price']}: {$price}, {$budgetLabels['stock']}: {$qty}";

                $desc = isset($row['description'])
                    ? itxchatbot_sanitize_text($row['description'], 220)
                    : '';

                if ($desc !== '') {
                    $descLabel = $budgetLabels['product_description'];
                    $context[] = "{$descLabel}: {$desc}";
                }
            }
            $rs->free();
        } else {
            $brandPart = $brand ? ($language === 'vi' ? " của hãng {$brand}" : " of the {$brand}") : '';
            $categoryPart = $category ? ($language === 'vi' ? " thuộc loại {$category}" : " belong to the category {$category}") : '';
            $context[] = $language === 'vi'
                ? "Không tìm thấy sản phẩm{$brandPart}{$categoryPart} có giá dưới {$headerAmount}."
                : "No products{$brandPart}{$categoryPart} with prices below {$headerAmount}.";
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_keyword_detail_context')) {
    function itxchatbot_build_keyword_detail_context($db, $message, $language, $languageId = 1)
    {
        $context = [];
        $keywordLabels = itxchatbot_context_labels($language);
        $keywords = itxchatbot_extract_keywords($message);
        if (empty($keywords)) {
            return $context;
        }

        $mapPath = dirname(__DIR__) . '/text_utils_map.php';
        $config = file_exists($mapPath) ? include $mapPath : [];
        $genericKeywords = is_array($config) ? ($config['generic_keywords'] ?? []) : [];

        $filteredKeywords = [];
        foreach ($keywords as $keyword) {
            $length = function_exists('mb_strlen')
                ? mb_strlen($keyword, 'UTF-8')
                : strlen($keyword);

            if ($length < 3) {
                continue;
            }

            if (in_array($keyword, $genericKeywords, true)) {
                continue;
            }

            $filteredKeywords[] = $keyword;
        }

        if (empty($filteredKeywords)) {
            return $context;
        }

        $conditions = [];
        foreach ($filteredKeywords as $keyword) {
            $escaped = $db->real_escape_string($keyword);
            $conditions[] = "(pd.name LIKE '%{$escaped}%' OR p.model LIKE '%{$escaped}%' OR pd.meta_keyword LIKE '%{$escaped}%')";
        }

        if (empty($conditions)) {
            return $context;
        }

        $productDetailQuery = "
            SELECT p.product_id, p.model, p.price, p.quantity, pd.name, pd.description, ss.name AS stock_status
            FROM " . DB_PREFIX . "product p
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1
              AND pd.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p') . "
              AND (" . implode(' OR ', $conditions) . ")
            ORDER BY p.sort_order, pd.name
            LIMIT 10
        ";

        $result = $db->query($productDetailQuery);
        if ($result && $result->num_rows > 0) {
            $header = $language === 'vi'
                ? '=== CHI TIẾT SẢN PHẨM PHÙ HỢP CÂU HỎI ==='
                : '=== PRODUCT DETAILS MATCHING QUESTION ===';
            $context[] = $header;
            while ($row = $result->fetch_assoc()) {
                $description = itxchatbot_sanitize_text($row['description'], 200);
                $stockStatus = !empty($row['stock_status']) ? $row['stock_status'] : ($language === 'vi' ? 'Còn hàng' : 'In Stock');
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
                $priceDisplay = itxchatbot_format_price_display($row['price'], $language);
                $context[] = "{$row['name']} ({$keywordLabels['price']}: {$priceDisplay}, {$keywordLabels['stock']}: {$row['quantity']} - {$stockStatus})";
                if (!empty($description)) {
                    $descLabel = $keywordLabels['product_description'];
                    $context[] = "{$descLabel}: {$description}";
                }
            }
        }

        return $context;
    }
}
