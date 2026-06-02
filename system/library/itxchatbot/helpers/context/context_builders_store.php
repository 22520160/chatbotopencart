<?php

/**
 * Store and contact information context builders.
 */

if (!function_exists('itxchatbot_build_contact_context')) {
    function itxchatbot_build_contact_context($db, $language, $languageId = 1)
    {
        $context = [];

        $context[] = 'CONTEXT_FOCUS: contact_only';

        $instruction = ($language === 'en')
            ? 'Respond briefly with the store contact details only. Do not mention product lists unless the customer specifically asks.'
            : 'Tra loi ngan gon bang thong tin lien he cua cua hang, khong liet ke san pham hoac noi dung khac neu khach hang chua hoi.';

        $context[] = $instruction;

        $storeQuery = "
            SELECT `key`, `value`
            FROM " . DB_PREFIX . "setting 
            WHERE code = 'config' 
              AND `key` IN ('config_name', 'config_address', 'config_telephone', 'config_email')
            LIMIT 10
        ";

        $result = $db->query($storeQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = '=== STORE CONTACT ===';
            while ($row = $result->fetch_assoc()) {
                $key = isset($row['key']) ? trim($row['key']) : '';
                $value = isset($row['value']) ? trim($row['value']) : '';
                if ($key === '' || $value === '') {
                    continue;
                }

                $type = '';
                $label = '';
                if ($key === 'config_name') {
                    $type = 'name';
                    $label = $language === 'vi' ? 'Tên cửa hàng' : 'Store Name';
                } elseif ($key === 'config_address') {
                    $type = 'address';
                    $label = $language === 'vi' ? 'Địa chỉ' : 'Address';
                } elseif ($key === 'config_telephone') {
                    $type = 'telephone';
                    $label = $language === 'vi' ? 'Điện thoại' : 'Telephone';
                } elseif ($key === 'config_email') {
                    $type = 'email';
                    $label = $language === 'vi' ? 'Email' : 'Email';
                } else {
                    continue;
                }

                $token = '[[itx_contact_info|' . $type . '|' . base64_encode($value) . ']]';
                $context[] = "{$label}: {$token}";
            }
        } else {
            $fallback = ($language === 'en')
                ? 'Store contact information is not configured in the database.'
                : 'Khong tim thay thong tin lien he cua cua hang trong co so du lieu.';
            $context[] = $fallback;
        }

        if ($result) {
            $result->free();
        }

        return $context;
    }
}

if (!function_exists('itxchatbot_build_store_snapshot_context')) {
    function itxchatbot_build_store_snapshot_context($db, $language, $languageId = 1)
    {
        $context = [];
        $snapshotLabels = itxchatbot_context_labels($language);

        $productQuery = "
            SELECT p.product_id, p.model, p.price, p.quantity, p.status, p.date_added,
                   p.weight, p.length, p.width, p.height, p.location, p.points, p.minimum,
                   pd.name, pd.description, ss.name as stock_status
            FROM " . DB_PREFIX . "product p
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "stock_status ss ON p.stock_status_id = ss.stock_status_id AND ss.language_id = {$languageId}
            WHERE p.status = 1 AND pd.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY p.date_added DESC
            LIMIT 10
        ";
        $result = $db->query($productQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== AVAILABLE PRODUCTS ===";
            while ($row = $result->fetch_assoc()) {
                $description = itxchatbot_sanitize_text($row['description'], 200);
                $dateAdded = date('M d, Y', strtotime($row['date_added']));
                $price = itxchatbot_format_price_display($row['price'], $language);
                $weight = $row['weight'] > 0 ? ", " . $snapshotLabels['weight'] . ": {$row['weight']}kg" : "";
                $dimensions = "";
                if ($row['length'] > 0 || $row['width'] > 0 || $row['height'] > 0) {
                    $dimensions = ", " . $snapshotLabels['size'] . ": {$row['length']}x{$row['width']}x{$row['height']}cm";
                }
                $stockStatus = !empty($row['stock_status']) ? $row['stock_status'] : ($language === 'vi' ? 'Còn hàng' : 'In Stock');
                $stockStatus = itxchatbot_localize_stock_status($stockStatus, $language) ?: $stockStatus;
                $context[] = $snapshotLabels['product'] . ": {$row['name']} (" . $snapshotLabels['price'] . ": {$price}, " . $snapshotLabels['stock'] . ": {$row['quantity']} - {$stockStatus}, " . $snapshotLabels['added'] . ": {$dateAdded}{$weight}{$dimensions}) - {$description}";
            }
        }

        $popularQuery = "
            SELECT pv.viewed, p.product_id, pd.name, p.price
            FROM " . DB_PREFIX . "product_viewed pv
            JOIN " . DB_PREFIX . "product p ON pv.product_id = p.product_id
            JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            WHERE p.status = 1 AND pd.language_id = {$languageId} AND pv.viewed > 0
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY pv.viewed DESC
            LIMIT 10
        ";
        $result = $db->query($popularQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== POPULAR PRODUCTS (BY VIEWS) ===";
            while ($row = $result->fetch_assoc()) {
                $price = itxchatbot_format_price_display($row['price'], $language);
                $context[] = $snapshotLabels['popular'] . ": {$row['name']} - {$price} ({$row['viewed']} views)";
            }
        }

        $relatedQuery = "
            SELECT p1.product_id, pd1.name as product_name, pd2.name as related_name, p2.price as related_price
            FROM " . DB_PREFIX . "product_related pr
            JOIN " . DB_PREFIX . "product p1 ON pr.product_id = p1.product_id
            JOIN " . DB_PREFIX . "product p2 ON pr.related_id = p2.product_id
            JOIN " . DB_PREFIX . "product_description pd1 ON p1.product_id = pd1.product_id
            JOIN " . DB_PREFIX . "product_description pd2 ON p2.product_id = pd2.product_id
            WHERE p1.status = 1 AND p2.status = 1 AND pd1.language_id = {$languageId} AND pd2.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p1') . "
              AND " . itxchatbot_canonical_product_condition('p2') . "
            ORDER BY pd1.name
            LIMIT 10
        ";
        $result = $db->query($relatedQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== PRODUCT RELATIONSHIPS ===";
            while ($row = $result->fetch_assoc()) {
                $context[] = $snapshotLabels['related'] . ": {$row['product_name']} + {$row['related_name']} (\$" . number_format($row['related_price'], 2) . ")";
            }
        }

        $attributeQuery = "
            SELECT p.product_id, pd.name as product_name, ad.name as attribute_name, pa.text as attribute_value
            FROM " . DB_PREFIX . "product_attribute pa
            LEFT JOIN " . DB_PREFIX . "product p ON pa.product_id = p.product_id
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            LEFT JOIN " . DB_PREFIX . "attribute_description ad ON pa.attribute_id = ad.attribute_id
            WHERE p.status = 1 AND pa.language_id = {$languageId} AND pd.language_id = {$languageId} AND ad.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY pd.name, ad.name
            LIMIT 10
        ";
        $result = $db->query($attributeQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== PRODUCT SPECIFICATIONS ===";
            while ($row = $result->fetch_assoc()) {
                $context[] = "{$row['product_name']}: {$row['attribute_name']} = {$row['attribute_value']}";
            }
        }

        $reviewQuery = "
            SELECT pd.name, r.author, r.rating, r.text, r.date_added
            FROM " . DB_PREFIX . "review r
            LEFT JOIN " . DB_PREFIX . "product p ON r.product_id = p.product_id
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            WHERE r.status = 1 AND p.status = 1 AND pd.language_id = {$languageId}
              AND " . itxchatbot_canonical_product_condition('p') . "
            ORDER BY r.date_added DESC
            LIMIT 10
        ";
        $result = $db->query($reviewQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== CUSTOMER REVIEWS & RATINGS ===";
            while ($row = $result->fetch_assoc()) {
                $reviewText = strip_tags($row['text']);
                $reviewText = substr($reviewText, 0, 100) . '...';
                $stars = str_repeat('★', (int)$row['rating']) . str_repeat('☆', 5 - (int)$row['rating']);
                $date = date('M Y', strtotime($row['date_added']));
                $context[] = "{$row['name']}: {$stars} ({$row['rating']}/5) by {$row['author']} ({$date}) - {$reviewText}";
            }
        }

        $categoryQuery = "
            SELECT c.category_id, c.parent_id, c.status,
                   cd.name, cd.description
            FROM " . DB_PREFIX . "category c
            LEFT JOIN " . DB_PREFIX . "category_description cd ON c.category_id = cd.category_id
            WHERE c.status = 1 AND cd.language_id = {$languageId}
            ORDER BY c.sort_order
            LIMIT 10
        ";
        $result = $db->query($categoryQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== PRODUCT CATEGORIES ===";
            while ($row = $result->fetch_assoc()) {
                $parentText = $row['parent_id'] == 0 ? 'Main Category' : 'Subcategory';
                $context[] = "Category: {$row['name']} ({$parentText})";
            }
        }

        $couponQuery = "
            SELECT name, code, type, discount, total, date_start, date_end
            FROM " . DB_PREFIX . "coupon
            WHERE status = 1 AND (
                date_end IS NULL
                OR date_end = 0
                OR NULLIF(date_end, 0) >= CURDATE()
            )
            ORDER BY discount DESC
            LIMIT 10
        ";
        $result = $db->query($couponQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== ACTIVE PROMOTIONS & COUPONS ===";
            while ($row = $result->fetch_assoc()) {
                $discountText = $row['type'] == 'P' ? $row['discount'] . '% off' : '$' . $row['discount'] . ' off';
                $minOrder = $row['total'] > 0 ? " (min order: $" . $row['total'] . ")" : "";
                $expiry = $row['date_end'] != '0000-00-00' ? " expires " . $row['date_end'] : " no expiry";
                $context[] = "Coupon: {$row['name']} - Code: {$row['code']} - {$discountText}{$minOrder} -{$expiry}";
            }
        }

        $discountQuery = "
            SELECT p.product_id, pd.name, pd_disc.quantity, pd_disc.price, p.price as original_price
            FROM " . DB_PREFIX . "product_discount pd_disc
            LEFT JOIN " . DB_PREFIX . "product p ON pd_disc.product_id = p.product_id
            LEFT JOIN " . DB_PREFIX . "product_description pd ON p.product_id = pd.product_id
            WHERE p.status = 1 AND pd.language_id = {$languageId} 
              AND " . itxchatbot_canonical_product_condition('p') . "
            AND (
                pd_disc.date_end IS NULL
                OR pd_disc.date_end = 0
                OR NULLIF(pd_disc.date_end, 0) >= CURDATE()
            )
            ORDER BY pd.name, pd_disc.quantity
            LIMIT 10
        ";
        $result = $db->query($discountQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== BULK PRICING & DISCOUNTS ===";
            while ($row = $result->fetch_assoc()) {
                $savings = $row['original_price'] - $row['price'];
                $context[] = "{$row['name']}: Buy {$row['quantity']}+ for \$" . number_format($row['price'], 2) . " each (save \$" . number_format($savings, 2) . ")";
            }
        }

        $manufacturerQuery = "
            SELECT m.manufacturer_id, m.name
            FROM " . DB_PREFIX . "manufacturer m
            ORDER BY m.name
            LIMIT 10
        ";
        $result = $db->query($manufacturerQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== AVAILABLE BRANDS/MANUFACTURERS ===";
            $brandDescription = $language === 'vi' ? 'Thông tin thương hiệu' : 'Brand/Manufacturer';
            while ($row = $result->fetch_assoc()) {
                $context[] = $snapshotLabels['brand'] . ": {$row['name']} - {$brandDescription}";
            }
        }

        $shippingPaymentQuery = "
            SELECT `key`, `value` 
            FROM " . DB_PREFIX . "setting 
            WHERE `key` IN (
                'config_shipping', 'config_checkout', 'payment_cod_status', 'payment_free_checkout_status',
                'shipping_flat_status', 'shipping_flat_cost', 'config_order_status_id', 'config_payment'
            ) OR `key` LIKE '%_status' AND (`key` LIKE 'payment_%' OR `key` LIKE 'shipping_%')
            ORDER BY `key`
            LIMIT 10
        ";
        $result = $db->query($shippingPaymentQuery);
        if ($result && $result->num_rows > 0) {
            $paymentMethods = [];
            $shippingMethods = [];
            $context[] = "=== SHIPPING & PAYMENT OPTIONS ===";
            while ($row = $result->fetch_assoc()) {
                if (strpos($row['key'], 'payment_') === 0 && strpos($row['key'], '_status') !== false && $row['value'] == '1') {
                    $method = str_replace(['payment_', '_status'], '', $row['key']);
                    $paymentMethods[] = ucwords(str_replace('_', ' ', $method));
                } elseif (strpos($row['key'], 'shipping_') === 0 && strpos($row['key'], '_status') !== false && $row['value'] == '1') {
                    $method = str_replace(['shipping_', '_status'], '', $row['key']);
                    $shippingMethods[] = ucwords(str_replace('_', ' ', $method));
                }
            }
            if (!empty($paymentMethods)) {
                $context[] = "Payment Methods Available: " . implode(', ', $paymentMethods);
            }
            if (!empty($shippingMethods)) {
                $context[] = "Shipping Methods Available: " . implode(', ', $shippingMethods);
            }
        }

        $infoQuery = "
            SELECT i.information_id, id.title, id.description
            FROM " . DB_PREFIX . "information i
            LEFT JOIN " . DB_PREFIX . "information_description id ON i.information_id = id.information_id
            WHERE i.status = 1 AND id.language_id = {$languageId}
            ORDER BY i.sort_order, id.title
            LIMIT 10
        ";
        $result = $db->query($infoQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== STORE POLICIES & INFORMATION ===";
            while ($row = $result->fetch_assoc()) {
                $description = strip_tags(html_entity_decode($row['description'], ENT_QUOTES, 'UTF-8'));
                $description = trim($description);
                $description = !empty($description) ? substr($description, 0, 150) . '...' : 'Please contact us for details';
                $context[] = "{$row['title']}: {$description}";
            }
        }

        $taxQuery = "
            SELECT tc.title as tax_class, tc.description, tr.name as tax_name, tr.rate, tr.type
            FROM " . DB_PREFIX . "tax_class tc
            LEFT JOIN " . DB_PREFIX . "tax_rule tru ON tc.tax_class_id = tru.tax_class_id
            LEFT JOIN " . DB_PREFIX . "tax_rate tr ON tru.tax_rate_id = tr.tax_rate_id
            WHERE tr.rate > 0
            ORDER BY tc.title, tr.rate
            LIMIT 10
        ";
        $result = $db->query($taxQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== TAX INFORMATION ===";
            while ($row = $result->fetch_assoc()) {
                if ($row['type'] == 'P') {
                    $rateDisplay = number_format($row['rate'], 2) . '%';
                } else {
                    $rateDisplay = itxchatbot_format_price_display($row['rate'], $language);
                }
                $taxClass = !empty($row['tax_class']) ? $row['tax_class'] : 'Standard';
                $description = !empty($row['description']) ? ' (' . $row['description'] . ')' : '';
                $context[] = "Tax: {$row['tax_name']} - {$rateDisplay} for {$taxClass}{$description}";
            }
        }

        $simpleTaxQuery = "
            SELECT name, rate, type
            FROM " . DB_PREFIX . "tax_rate
            WHERE rate > 0
            ORDER BY rate DESC
            LIMIT 10
        ";
        $result = $db->query($simpleTaxQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== TAX RATES ===";
            while ($row = $result->fetch_assoc()) {
                if ($row['type'] == 'P') {
                    $rateDisplay = number_format($row['rate'], 2) . '%';
                } else {
                    $rateDisplay = itxchatbot_format_price_display($row['rate'], $language);
                }
                $context[] = "Tax Rate: {$row['name']} - {$rateDisplay}";
            }
        }

        $storeQuery = "
            SELECT 
                CASE 
                    WHEN `key` = 'config_name' THEN CONCAT('Name: ', `value`)
                    WHEN `key` = 'config_address' THEN CONCAT('Address: ', `value`)
                    WHEN `key` = 'config_telephone' THEN CONCAT('Telephone: ', `value`)
                    WHEN `key` = 'config_email' THEN CONCAT('Email: ', `value`)
                END AS store_info
            FROM " . DB_PREFIX . "setting 
            WHERE code = 'config' 
            AND `key` IN ('config_name', 'config_address', 'config_telephone', 'config_email')
            LIMIT 10
        ";
        $result = $db->query($storeQuery);
        if ($result && $result->num_rows > 0) {
            $context[] = "=== STORE INFORMATION ===";
            while ($row = $result->fetch_assoc()) {
                if (!empty($row['store_info'])) {
                    $context[] = $row['store_info'];
                }
            }
        }

        $currencyQuery = "
            SELECT title, code, symbol_left, symbol_right
            FROM " . DB_PREFIX . "currency
            WHERE status = 1
            ORDER BY title
            LIMIT 10
        ";
        $result = $db->query($currencyQuery);
        if ($result && $result->num_rows > 0) {
            $currencies = [];
            while ($row = $result->fetch_assoc()) {
                $symbol = !empty($row['symbol_left']) ? $row['symbol_left'] : $row['symbol_right'];
                $currencies[] = "{$row['title']} ({$row['code']}) {$symbol}";
            }
            if (!empty($currencies)) {
                $context[] = "=== SUPPORTED CURRENCIES ===";
                $context[] = "Available currencies: " . implode(', ', $currencies);
            }
        }

        $languageQuery = "
            SELECT name, code
            FROM " . DB_PREFIX . "language
            WHERE status = 1
            ORDER BY sort_order, name
            LIMIT 10
        ";
        $result = $db->query($languageQuery);
        if ($result && $result->num_rows > 0) {
            $languages = [];
            while ($row = $result->fetch_assoc()) {
                $languages[] = "{$row['name']} ({$row['code']})";
            }
            if (!empty($languages)) {
                $context[] = "=== SUPPORTED LANGUAGES ===";
                $context[] = "Available languages: " . implode(', ', $languages);
            }
        }

        return $context;
    }
}
