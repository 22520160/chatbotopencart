<?php

/**
 * Intent, language, and greeting helpers for the chatbot.
 */

if (!function_exists('itxchatbot_detect_language')) {
    function itxchatbot_detect_language($message)
    {
        if (!is_string($message) || $message === '') {
            return 'vi';
        }

        $lower = mb_strtolower($message, 'UTF-8');

        if (preg_match('/[àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ]/iu', $message)) {
            return 'vi';
        }

        $vietnameseTerms = ['xin chào', 'chào', 'bạn', 'cửa hàng', 'điện thoại', 'giá', 'giúp', 'tư vấn', 'so sánh', 'mình', 'xin chao', 'chao', 'ban', 'cua hang', 'dien thoai', 'gia', 'giup', 'tu van', 'so sanh'];
        foreach ($vietnameseTerms as $term) {
            if (strpos($lower, $term) !== false) {
                return 'vi';
            }
        }

        $englishTerms = [
            'hello',
            'hi',
            'hey',
            'price',
            'compare',
            'detail',
            'thanks',
            'thank you',
            'help',
            'support',
            'product',
            'shipping',
            'laptop',
            'phone',
            'tablet',
            'headphone',
            'camera',
            'under',
            'any',
            'budget',
            'recommend',
            'options',
            'best',
            'show',
            'list',
            'search',
            'find'
        ];
        foreach ($englishTerms as $term) {
            if (strpos($lower, $term) !== false) {
                return 'en';
            }
        }

        $containsCurrencyOrDigit = preg_match('/[\p{Sc}]/u', $message) || preg_match('/\d/', $message);
        $asciiOnly = preg_replace('/[^\x00-\x7F]/', '', $message);
        if (
            $containsCurrencyOrDigit
            && $asciiOnly !== ''
            && preg_match('/[A-Za-z]/', $asciiOnly)
            && preg_match('/^[\x00-\x7F\s]+$/', $asciiOnly)
        ) {
            return 'en';
        }

        return 'vi';
    }
}

if (!function_exists('itxchatbot_language_instruction')) {
    function itxchatbot_language_instruction($language, $tone = 'default')
    {
        if ($language === 'en') {
            if ($tone === 'greeting') {
                return "Respond in English with one short, lively sentence that feels warm and personable. Avoid mentioning products, services, or store information. Do not reference this instruction.";
            }
            return "Reply in English using an upbeat, conversational tone with natural variety and warmth. Open with one engaging sentence that acknowledges the shopper, then provide at least five additional sentences (or two short paragraphs) that explore the available options before you wrap up. When you use bullets, keep each bullet to two full sentences so the answer feels substantial and helpful. Blend product facts into smooth sentences that highlight value or key differences instead of repeating the same structure, and finish with an inviting offer to help further. Switch languages only if the user explicitly asks, and do not mention this instruction.";
        }

        if ($tone === 'greeting') {
            return "Hãy trả lời bằng tiếng Việt với một câu ngắn gọn, sinh động, ấm áp và gần gũi. Tránh đề cập đến sản phẩm, dịch vụ hoặc thông tin cửa hàng. Không tham khảo hướng dẫn này.";
        }

        return "Trả lời bằng tiếng Việt với mức độ chi tiết tương đương câu trả lời tiếng Anh. Bắt đầu bằng lời xác nhận ấm áp nhắc lại nhu cầu của khách, rồi mô tả từng sản phẩm bằng tối thiểu bốn câu trọn vẹn: câu đầu nêu bật điểm mạnh hoặc thông số chính, câu tiếp theo giải thích lợi ích thực tế hoặc nhóm khách phù hợp. Khi nhắc tới giá, chỉ hiển thị giá bằng đồng Việt Nam (ví dụ: “≈ 26.329.000 đồng”) và nối với lợi ích nổi bật để tránh danh sách khô khan. Có thể dùng đoạn văn ngắn hoặc gạch đầu dòng nhưng mỗi gạch phải là câu đầy đủ, không liệt kê ngắn ngủn. Kết thúc bằng lời mời hỗ trợ thêm, chỉ đổi ngôn ngữ khi khách yêu cầu rõ ràng và tuyệt đối không nhắc tới hướng dẫn này.";
    }
}
if (!function_exists('itxchatbot_is_greeting')) {
    function itxchatbot_is_greeting($message)
    {
        if (!is_string($message)) {
            return false;
        }

        $trimmed = trim($message);
        if ($trimmed === '') {
            return false;
        }

        if (mb_strlen($trimmed, 'UTF-8') > 40) {
            return false;
        }

        $lower = mb_strtolower($trimmed, 'UTF-8');
        $normalized = itxchatbot_normalize_text($trimmed);
        $normalizedPatternSource = $normalized !== '' ? $normalized : '';

        $mapData = include __DIR__ . '/text_utils_map.php';
        $greetings = $mapData['greetings'];

        foreach ($greetings as $greet) {
            if ($greet === '') {
                continue;
            }

            $greetLower = function_exists('mb_strtolower')
                ? mb_strtolower($greet, 'UTF-8')
                : strtolower($greet);

            $unicodePattern = '/(?<!\p{L})' . preg_quote($greetLower, '/') . '(?!\p{L})/u';
            if (preg_match($unicodePattern, $lower)) {
                return true;
            }

            if ($normalizedPatternSource === '') {
                continue;
            }

            $normalizedGreeting = itxchatbot_normalize_text($greet);
            if ($normalizedGreeting === '') {
                continue;
            }

            $asciiPattern = '/(?<![a-z0-9])' . preg_quote($normalizedGreeting, '/') . '(?![a-z0-9])/';
            if (preg_match($asciiPattern, $normalizedPatternSource)) {
                return true;
            }
        }

        $keywords = itxchatbot_extract_keywords($message);
        return empty($keywords);
    }
}

if (!function_exists('itxchatbot_detect_intent')) {
    function itxchatbot_detect_intent($message)
    {
        $normalizedMessage = itxchatbot_normalize_text($message);
        $lowerMsg = mb_strtolower(trim($message), 'UTF-8');
        $keywordAsciiMsg = itxchatbot_keyword_ascii($message);

        $comparePattern = '/(so sanh|so sánh|compare|versus|vs|difference between|doi chieu|đối chiếu|so sanh voi|so sánh với)/iu';
        $categoryPattern = '/(phân loại|phan loai|categor(?:y|ies|ize)|group (?:products?|items?)|theo danh mục|phân chia danh mục)/iu';

        if (preg_match($comparePattern, $lowerMsg) || ($normalizedMessage !== '' && preg_match('/(so sanh|compare|versus|vs|difference between|doi chieu|so sanh voi)/iu', $normalizedMessage))) {
            return 'compare';
        }

        if (preg_match($categoryPattern, $lowerMsg)) {
            return 'category_group';
        }

        $contactPatternAscii = '/\b(lien he|contact|hotline|call|email|support team|customer service|customer support|bo phan ho tro|ho tro khach hang)\b/i';
        if (
            ($normalizedMessage !== '' && preg_match($contactPatternAscii, $normalizedMessage))
            || ($keywordAsciiMsg !== '' && preg_match($contactPatternAscii, $keywordAsciiMsg))
            || preg_match('/\b(support|contact|customer (?:service|support)|hotline)\b/iu', $lowerMsg)
        ) {
            return 'contact';
        }

        $newProductPatternEn = '/\b(new\s+(products?|arrivals?)|latest\s+products?|recent\s+products?|what\'?s\s+new|brand\s+new\s+(items?|products?))\b/i';
        $newProductPatternVi = '/\b(sản phẩm mới|hàng mới|mới về|mới nhập|mới cập nhật|sản phẩm vừa về|sản phẩm vừa ra|mới ra mắt|mới nhất)\b/iu';

        if (
            preg_match($newProductPatternEn, $lowerMsg)
            || preg_match($newProductPatternVi, $lowerMsg)
            || ($keywordAsciiMsg !== '' && preg_match('/\b(san pham moi|hang moi|moi ve|moi nhap|moi cap nhat|san pham vua ve|san pham vua ra|moi ra mat|moi nhat)\b/i', $keywordAsciiMsg))
            || ($normalizedMessage !== '' && preg_match('/\b(san pham moi|hang moi|moi ve|moi nhap|moi cap nhat|san pham vua ve|san pham vua ra|moi ra mat|moi nhat)\b/i', $normalizedMessage))
        ) {
            return 'new_products';
        }

        $promotionPattern = '/\b(khuyến mãi|khuyến mại|khuyen mai|ưu đãi|uu dai|giảm giá|giam gia|sale|flash sale|promotion|promotions|discount|discounts|voucher)\b/iu';
        if (
            preg_match($promotionPattern, $lowerMsg)
            || ($keywordAsciiMsg !== '' && preg_match('/\b(khuyen mai|uu dai|giam gia|sale|promotion|discount|voucher)\b/i', $keywordAsciiMsg))
            || ($normalizedMessage !== '' && preg_match('/\b(khuyen mai|uu dai|giam gia|sale|promotion|discount|voucher)\b/i', $normalizedMessage))
        ) {
            return 'promotion';
        }

        $inventoryAsciiTriggers = [
            'o day co ban gi',
            'o day dang ban gi',
            'o day ban gi',
            'o day ban nhung gi',
            'o day dang ban nhung gi',
            'o day ban nhung mat hang nao',
            'tai day co ban gi',
            'tai day dang ban gi',
            'tai day ban gi',
            'tai day ban nhung gi',
            'tai day ban nhung mat hang nao',
            'cua hang co ban gi',
            'cua hang dang ban gi',
            'cua hang ban gi',
            'cua hang ban nhung gi',
            'shop co ban gi',
            'shop dang ban gi',
            'shop ban gi',
            'shop ban nhung gi',
            'ban gi day',
            'ban gi tai day',
            'ban gi o day',
            'ban nhung gi day',
            'ban nhung gi tai day',
            'ban nhung gi o day',
            'ban nhung mat hang nao',
            'ban mat hang gi',
            'o day co gi ban',
            'tai day co gi ban',
            'cua hang co gi ban',
            'shop co gi ban',
            // English triggers
            'what do you sell here',
            'what are you selling here',
            'what do you have for sale here',
            'what items do you sell here',
            'what products do you sell here',
            'what products are being sold here',
            'what do you sell at this place',
            'what are you selling at this place',
            'what do you have for sale at this place',
            'what items do you sell at this place',
            'what products do you sell at this place',
        ];

        if ($keywordAsciiMsg !== '') {
            foreach ($inventoryAsciiTriggers as $phrase) {
                if ($phrase === '') {
                    continue;
                }
                if (strpos($keywordAsciiMsg, $phrase) !== false) {
                    return 'inventory_overview';
                }
            }
        }

        $inventoryPatternEn = '/\b(what\s+do\s+you\s+sell(?:\s+here)?|what\s+products\s+do\s+you\s+sell|what\s+items\s+do\s+you\s+carry|what\s+do\s+you\s+offer|what\s+do\s+you\s+have\s+(?:here|in\s+store))\b/i';
        if (preg_match($inventoryPatternEn, $lowerMsg)) {
            return 'inventory_overview';
        }

        if (preg_match('/(tất cả|toàn bộ|danh sách|hiện có|đang bán|trong cửa hàng|còn hàng|available|list|show all)/iu', $lowerMsg)) {
            return 'list';
        }

        if (preg_match('/(có\s*bán|co ban|còn\s*hàng|con hang|còn\s*ko|con ko|còn\s*không|con khong|có\s*hàng|co hang|available|stock)/iu', $lowerMsg)) {
            return 'availability';
        }

        $detailPatternVi = '/(chi tiết|thông tin|về|mã|details?|specs?|cụ thể)/iu';
        $detailPatternAscii = '/(chi tiet|thong tin|ve|ma|details?|specs?|cu the)/iu';
        if (
            preg_match($detailPatternVi, $lowerMsg)
            || ($keywordAsciiMsg !== '' && preg_match($detailPatternAscii, $keywordAsciiMsg))
            || ($normalizedMessage !== '' && preg_match($detailPatternAscii, $normalizedMessage))
        ) {
            return 'detail';
        }

        return 'general';
    }
}

if (!function_exists('itxchatbot_is_product_related')) {
    function itxchatbot_is_product_related($message)
    {
        if (!is_string($message)) {
            return false;
        }

        $trimmed = trim($message);
        if ($trimmed === '') {
            return false;
        }

        $mapData = include __DIR__ . '/text_utils_map.php';
        $productTerms = $mapData['product_terms'] ?? [];
        $brandTerms = $mapData['brand_terms'] ?? [];
        $catalogTerms = array_unique(array_merge($productTerms, $brandTerms));
        if (
            preg_match('/(\$|usd|vn?d|vnd|₫|dong|đồng)/iu', $trimmed) ||
            preg_match('/\d+\s?(k|ngan|ngàn|nghìn|tr|triệu|trieu)/iu', $trimmed)
        ) {
            return true;
        }

        $normalized = itxchatbot_keyword_ascii($trimmed);
        if ($normalized !== '') {
            foreach ($catalogTerms as $term) {
                if ($term === '') {
                    continue;
                }
                if (strpos($normalized, $term) !== false) {
                    return true;
                }
            }
        }

        $keywords = itxchatbot_extract_keywords($trimmed);
        if (!empty($keywords)) {
            foreach ($keywords as $keyword) {
                $keywordAscii = itxchatbot_keyword_ascii($keyword);
                if ($keywordAscii === '') {
                    continue;
                }
                if (in_array($keywordAscii, $catalogTerms, true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
