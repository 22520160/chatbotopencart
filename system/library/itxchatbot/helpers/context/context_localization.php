<?php

/**
 * Localization helpers and common label lookups for contexts.
 */

if (!function_exists('itxchatbot_localize_stock_status')) {
    function itxchatbot_localize_stock_status($status, string $language): string
    {
        $text = is_string($status) ? trim($status) : '';

        if ($text === '' || $language !== 'vi') {
            return $text;
        }

        $normalized = function_exists('mb_strtolower')
            ? mb_strtolower($text, 'UTF-8')
            : strtolower($text);
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        $map = [
            'in stock' => 'Còn hàng',
            'out of stock' => 'Hết hàng',
            'pre-order' => 'Đặt trước',
            'pre order' => 'Đặt trước',
            'preorder' => 'Đặt trước',
            'backorder' => 'Nhận đặt trước',
            'available soon' => 'Sẽ có hàng sớm',
        ];

        if (isset($map[$normalized])) {
            return $map[$normalized];
        }

        if (preg_match('/(\d+)(?:\s*(?:-|to)\s*(\d+))?\s*(?:business\s+)?days?\b/iu', $normalized, $matches)) {
            $range = isset($matches[2]) && $matches[2] !== ''
                ? $matches[1] . '-' . $matches[2]
                : $matches[1];

            return "Giao trong {$range} ngày";
        }

        if (preg_match('/(\d+)(?:\s*(?:-|to)\s*(\d+))?\s*hours?\b/iu', $normalized, $matches)) {
            $range = isset($matches[2]) && $matches[2] !== ''
                ? $matches[1] . '-' . $matches[2]
                : $matches[1];

            return "Giao trong {$range} giờ";
        }

        return $text;
    }
}

if (!function_exists('itxchatbot_context_labels')) {
    function itxchatbot_context_labels(string $language): array
    {
        $lang = $language === 'vi' ? 'vi' : 'en';
        $translations = [
            'model' => ['en' => 'Model', 'vi' => 'Mẫu'],
            'price' => ['en' => 'Price', 'vi' => 'Giá'],
            'stock' => ['en' => 'Stock', 'vi' => 'Tồn kho'],
            'brand' => ['en' => 'Brand', 'vi' => 'Thương hiệu'],
            'weight' => ['en' => 'Weight', 'vi' => 'Khối lượng'],
            'size' => ['en' => 'Size', 'vi' => 'Kích thước'],
            'added' => ['en' => 'Added', 'vi' => 'Ngày thêm'],
            'product' => ['en' => 'Product', 'vi' => 'Sản phẩm'],
            'popular' => ['en' => 'Popular', 'vi' => 'Được quan tâm'],
            'related' => ['en' => 'Goes well together', 'vi' => 'Kết hợp tốt'],
            'description' => ['en' => 'Description', 'vi' => 'Mô tả'],
            'product_description' => ['en' => 'Product Description', 'vi' => 'Mô tả sản phẩm'],
        ];

        $labels = [];
        foreach ($translations as $key => $options) {
            $labels[$key] = $options[$lang] ?? $options['en'];
        }

        return $labels;
    }
}
