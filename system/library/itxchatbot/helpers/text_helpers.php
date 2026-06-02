<?php

/**
 * Shared text manipulation utilities for the chatbot.
 */

if (!function_exists('itxchatbot_category_alias_map')) {
    function itxchatbot_category_alias_map(): array
    {
        return [
            // 'điện thoại' => ['điện thoại', 'dien thoai', 'smartphone', 'phone', 'phones', 'mobile'],
            // 'laptop' => ['laptop', 'máy tính xách tay', 'may tinh xach tay', 'notebook'],
            // 'máy tính' => ['máy tính', 'may tinh', 'pc', 'desktop', 'máy bàn', 'may ban'],
            // 'tablet' => ['tablet', 'máy tính bảng', 'may tinh bang', 'ipad', 'tab'],
            // 'tai nghe' => ['tai nghe', 'headphone', 'headphones', 'earbud', 'earbuds', 'earphone', 'earphones'],
            // 'loa' => ['loa', 'speaker', 'speakers', 'bluetooth speaker', 'bluetooth speakers'],
            // 'màn hình' => ['màn hình', 'man hinh', 'monitor', 'screen', 'display'],
            // 'máy ảnh' => ['máy ảnh', 'may anh', 'camera', 'dslr', 'mirrorless'],
            // 'tivi' => ['tivi', 'tv', 'television'],
            // 'máy in' => ['máy in', 'may in', 'printer', 'printers'],
            // 'máy chiếu' => ['máy chiếu', 'may chieu', 'projector', 'projectors'],
            'trái cây và rau củ sấy khô' => [
                'trái cây và rau củ sấy khô',
                'trái cây sấy khô',
                'trai cay say kho',
                'rau củ sấy khô',
                'rau cu say kho',
                'hoa quả sấy khô',
                'hoa qua say kho',
                'dried fruits & vegetables',
                'dried fruits and vegetables',
                'dried fruits',
                'dried vegetables',
            ],
            'hải sản đông lạnh và sản phẩm thủy sản' => [
                'hải sản đông lạnh',
                'hai san dong lanh',
                'sản phẩm thủy sản',
                'san pham thuy san',
                'frozen seafood',
                'seafood products',
                'frozen fish',
                'frozen shrimp',
                'frozen squid',
                'seafood (frozen)',
                'frozen seafood & aquatic products',
                'frozen aquatic products',
                'dried seafood',
                'dried aquatic',
            ],
            'sản phẩm giá trị gia tăng đông lạnh' => [
                'sản phẩm giá trị gia tăng đông lạnh',
                'san pham gia tri gia tang dong lanh',
                'frozen value-added products',
                'frozen value added products',
                'frozen va products',
                'frozen value-added',
                'frozen va',
            ],
            'sản phẩm giá trị gia tăng sấy khô' => [
                'sản phẩm giá trị gia tăng sấy khô',
                'san pham gia tri gia tang say kho',
                'dried value-added products',
                'dried value added products',
                'dried va products',
                'dried value-added',
            ],
            'thực phẩm đóng hộp' => [
                'thực phẩm đóng hộp',
                'thuc pham dong hop',
                'đồ đóng hộp',
                'do dong hop',
                'canned',
                'canned food',
                'canned foods',
                'canned products',
                'canned product',
                'canned goods',
                'canned seafood',
                'canned fish',
                'canned meat',
                'canned vegetables',
            ],
        ];
    }
}

if (!function_exists('itxchatbot_sanitize_text')) {
    function itxchatbot_sanitize_text($text, $limit = 400)
    {
        $decoded = html_entity_decode($text ?? '', ENT_QUOTES, 'UTF-8');
        $stripped = strip_tags($decoded);
        $stripped = preg_replace('/\s+/', ' ', $stripped);
        $stripped = trim($stripped);

        // Remove Vietnamese currency expressions to avoid AI using wrong units
        $stripped = preg_replace('/\b\d[\d\.\,]*(\s?(đ|đồng|vnđ|vnd))\b/iu', '', $stripped);
        $stripped = preg_replace('/\b\d[\d\.\,]*(\s?(triệu|nghìn|ngàn))\s?(đ|đồng|vnđ|vnd)?\b/iu', '', $stripped);

        if ($limit > 0) {
            if (function_exists('mb_strlen') && function_exists('mb_substr')) {
                if (mb_strlen($stripped, 'UTF-8') > $limit) {
                    $stripped = mb_substr($stripped, 0, $limit, 'UTF-8') . '...';
                }
            } else {
                if (strlen($stripped) > $limit) {
                    $stripped = substr($stripped, 0, $limit) . '...';
                }
            }
        }

        return $stripped;
    }
}

if (!function_exists('itxchatbot_extract_keywords')) {
    function itxchatbot_extract_keywords($message)
    {
        if (empty($message)) {
            return [];
        }

        $lower = function_exists('mb_strtolower')
            ? mb_strtolower($message, 'UTF-8')
            : strtolower($message);

        $words = preg_split('/[^\p{L}\p{N}]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY);

        $mapData = include __DIR__ . '/text_utils_map.php';
        $stopwords = $mapData['stopwords'];

        $freq = [];
        foreach ($words as $word) {
            $length = function_exists('mb_strlen') ? mb_strlen($word, 'UTF-8') : strlen($word);
            if ($length < 2) {
                continue;
            }
            if (in_array($word, $stopwords)) {
                continue;
            }
            if (!isset($freq[$word])) {
                $freq[$word] = 0;
            }
            $freq[$word]++;
        }

        arsort($freq);

        return array_keys(array_slice($freq, 0, 6, true));
    }

    function extractBudget($message)
    {
        if (!is_string($message) || trim($message) === '') {
            return null;
        }

        $normalized = preg_replace('/\s+/u', ' ', $message);
        $lower = function_exists('mb_strtolower')
            ? mb_strtolower($normalized, 'UTF-8')
            : strtolower($normalized);

        $parseNumber = static function ($raw) {
            $raw = trim((string)$raw);
            if ($raw === '') {
                return null;
            }

            $raw = str_replace(["\u{00A0}", ' '], '', $raw);
            $raw = preg_replace('/[^0-9\.,]/u', '', $raw);
            if ($raw === '') {
                return null;
            }

            $commaPos = strrpos($raw, ',');
            $dotPos   = strrpos($raw, '.');

            if ($commaPos !== false && $dotPos !== false) {
                if ($commaPos > $dotPos) {
                    $raw = str_replace('.', '', $raw);
                    $raw = str_replace(',', '.', $raw);
                } else {
                    $raw = str_replace(',', '', $raw);
                }
            } elseif ($commaPos !== false) {
                $decimals = strlen($raw) - $commaPos - 1;
                if ($decimals <= 2) {
                    $raw = str_replace(',', '.', $raw);
                } else {
                    $raw = str_replace(',', '', $raw);
                }
            } elseif ($dotPos !== false) {
                $decimals = strlen($raw) - $dotPos - 1;
                if ($decimals > 2) {
                    $raw = str_replace('.', '', $raw);
                }
            }

            $raw = str_replace(',', '', $raw);
            if (!is_numeric($raw)) {
                return null;
            }

            return (float)$raw;
        };

        $vndUnitPatterns = [
            '/(\d[\d\.\,]*)\s*(tri[eêệ]u|tr\b)/iu' => 1000000,
            '/(\d[\d\.\,]*)\s*(ngh[iì]n|ng[aà]n|k\b)/iu' => 1000,
        ];
        foreach ($vndUnitPatterns as $pattern => $multiplier) {
            if (preg_match($pattern, $lower, $match)) {
                $value = $parseNumber($match[1]);
                if ($value !== null) {
                    return ['amount' => $value * $multiplier, 'currency' => 'VND'];
                }
            }
        }

        $vndDirectPatterns = [
            '/₫\s*(\d[\d\.\,]*)/u',
            '/đ\s*(\d[\d\.\,]*)/iu',
            '/(\d[\d\.\,]*)\s*(vn?d|đ|dong|đồng)/iu',
        ];
        foreach ($vndDirectPatterns as $pattern) {
            if (preg_match($pattern, $lower, $match)) {
                $value = $parseNumber($match[1]);
                if ($value !== null) {
                    return ['amount' => $value, 'currency' => 'VND'];
                }
            }
        }

        $currencyPatterns = [
            'AUD' => [
                '/\$\s*(\d[\d\.\,]*)\s*(aud)/iu',
                '/(\d[\d\.\,]*)\s*(aud|australian\s+dollars?)/iu',
                '/(?:aud|australian\s+dollars?)\s*(\d[\d\.\,]*)/iu',
                '/au\$\s*(\d[\d\.\,]*)/iu',
                '/(\d[\d\.\,]*)\s*au\$/iu',
            ],
            'HKD' => [
                '/hk\$\s*(\d[\d\.\,]*)/iu',
                '/(\d[\d\.\,]*)\s*hk\$/iu',
                '/(\d[\d\.\,]*)\s*(hkd|hong\s+kong\s+dollars?)/iu',
                '/(?:hkd|hong\s+kong\s+dollars?)\s*(\d[\d\.\,]*)/iu',
            ],
            'USD' => [
                '/\$\s*(\d[\d\.\,]*)/u',
                '/(\d[\d\.\,]*)\s*\$/u',
                '/(\d[\d\.\,]*)\s*(usd|us\s*dollars?|dollars?|đô\s?la|do\s?la)/iu',
                '/(?:usd|us\s*dollars?|dollars?)\s*(\d[\d\.\,]*)/iu',
            ],
            'EUR' => [
                '/€\s*(\d[\d\.\,]*)/u',
                '/(\d[\d\.\,]*)\s*€/u',
                '/(\d[\d\.\,]*)\s*(eur|euro?s?)/iu',
                '/(?:eur|euro?s?)\s*(\d[\d\.\,]*)/iu',
            ],
            'GBP' => [
                '/£\s*(\d[\d\.\,]*)/u',
                '/(\d[\d\.\,]*)\s*£/u',
                '/(\d[\d\.\,]*)\s*(gbp|pounds?)/iu',
                '/(?:gbp|pounds?)\s*(\d[\d\.\,]*)/iu',
            ],
            'CNY' => [
                '/¥\s*(\d[\d\.\,]*)/u',
                '/(\d[\d\.\,]*)\s*¥/u',
                '/(\d[\d\.\,]*)\s*(cny|yuan|rmb)/iu',
                '/(?:cny|yuan|rmb)\s*(\d[\d\.\,]*)/iu',
            ],
            'INR' => [
                '/₹\s*(\d[\d\.\,]*)/u',
                '/(\d[\d\.\,]*)\s*₹/u',
                '/(\d[\d\.\,]*)\s*(inr|rupees?|rupee)/iu',
                '/(?:inr|rupees?|rupee)\s*(\d[\d\.\,]*)/iu',
            ],
        ];

        foreach ($currencyPatterns as $code => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $lower, $match)) {
                    $value = $parseNumber($match[1]);
                    if ($value !== null) {
                        return ['amount' => $value, 'currency' => $code];
                    }
                }
            }
        }

        return null;
    }

    function extractBrandOrCategory($message)
    {
        $text = mb_strtolower($message, 'UTF-8');

        $brands = ['samsung', 'apple', 'iphone', 'oppo', 'xiaomi', 'vivo', 'realme', 'asus', 'lenovo', 'hp', 'dell', 'acer', 'huawei', 'sony', 'canon', 'nikon', 'lg', 'msi', 'macbook', 'panasonic'];
        $categories = ['điện thoại', 'smartphone', 'phone', 'phones', 'laptop', 'máy tính', 'tablet', 'máy tính bảng', 'tai nghe', 'loa', 'màn hình', 'máy ảnh', 'camera', 'tivi', 'pc', 'máy in', 'projector'];

        $found = ['brand' => null, 'category' => null];

        foreach ($brands as $b) {
            if (strpos($text, $b) !== false) {
                $found['brand'] = $b;
                break;
            }
        }

        foreach ($categories as $c) {
            if (strpos($text, $c) !== false) {
                $found['category'] = $c;
                break;
            }
        }
        return $found;
    }
}

if (!function_exists('itxchatbot_strip_diacritics')) {
    function itxchatbot_strip_diacritics($text)
    {
        if (!is_string($text) || $text === '') {
            return $text;
        }

        if (class_exists('\Transliterator')) {
            $transliterator = \Transliterator::create('NFD; [:Nonspacing Mark:] Remove; NFC');
            if ($transliterator) {
                $text = $transliterator->transliterate($text);
            }
        }

        $mapData = include __DIR__ . '/text_utils_map.php';

        return strtr($text, $mapData['diacritics']);
    }
}

if (!function_exists('itxchatbot_normalize_text')) {
    function itxchatbot_normalize_text($text)
    {
        if (!is_string($text)) {
            $text = (string)$text;
        }

        $text = trim($text);
        if ($text === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false && $converted !== '') {
                $text = $converted;
            } else {
                $text = itxchatbot_strip_diacritics($text);
            }
        } else {
            $text = itxchatbot_strip_diacritics($text);
        }

        if (function_exists('mb_strtolower')) {
            $text = mb_strtolower($text, 'UTF-8');
        } else {
            $text = strtolower($text);
        }

        $text = preg_replace('/[^a-z0-9\-\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }
}

if (!function_exists('itxchatbot_keyword_ascii')) {
    function itxchatbot_keyword_ascii($text)
    {
        if (!is_string($text) || $text === '') {
            return '';
        }

        if (function_exists('mb_strtolower')) {
            $text = mb_strtolower($text, 'UTF-8');
        } else {
            $text = strtolower($text);
        }

        $mapData = include __DIR__ . '/text_utils_map.php';

        $text = strtr($text, $mapData['diacritics']);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }
}

if (!function_exists('itxchatbot_extract_comparison_targets')) {
    function itxchatbot_extract_comparison_targets($message)
    {
        $normalized = itxchatbot_keyword_ascii($message);
        if ($normalized === '') {
            return [];
        }

        $patterns = [
            '/so sanh\s+(.+?)\s+(?:voi|vs|va|and|&)\s+(.+)/u',
            '/compare\s+(.+?)\s+(?:with|vs|and|&)\s+(.+)/u',
            '/between\s+(.+?)\s+and\s+(.+)/u',
            '/(.+?)\s+(?:vs|versus)\s+(.+)/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized, $match)) {
                $first = trim($match[1]);
                $second = trim($match[2]);
                if ($first !== '' && $second !== '') {
                    return [$first, $second];
                }
            }
        }

        if (strpos($normalized, 'compare') !== false && strpos($normalized, ' and ') !== false) {
            $parts = explode(' and ', $normalized);
            if (count($parts) >= 2) {
                return [trim($parts[0]), trim($parts[1])];
            }
        }

        return [];
    }
}

if (!function_exists('itxchatbot_resolve_category_from_message')) {
    function itxchatbot_resolve_category_from_message($message)
    {
        if (!is_string($message) || trim($message) === '') {
            return null;
        }

        $ascii = itxchatbot_keyword_ascii($message);
        if ($ascii === '') {
            return null;
        }

        if (!function_exists('itxchatbot_category_alias_map')) {
            return null;
        }

        $aliasMap = itxchatbot_category_alias_map();

        foreach ($aliasMap as $canonical => $aliases) {
            if (!is_array($aliases)) {
                continue;
            }

            foreach ($aliases as $alias) {
                if (!is_string($alias) || $alias === '') {
                    continue;
                }

                $aliasAscii = itxchatbot_keyword_ascii($alias);
                if ($aliasAscii === '') {
                    continue;
                }

                if (strpos($ascii, $aliasAscii) !== false) {
                    if (function_exists('mb_strtolower')) {
                        return mb_strtolower($canonical, 'UTF-8');
                    }

                    return strtolower($canonical);
                }
            }
        }

        return null;
    }
}
