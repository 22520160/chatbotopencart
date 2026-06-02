<?php
return [

    // Vietnamese Diacritics Map
    'diacritics' => [
        // a
        'á' => 'a', 'à' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
        'ă' => 'a', 'ắ' => 'a', 'ằ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
        'â' => 'a', 'ấ' => 'a', 'ầ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',

        // A
        'Á' => 'A', 'À' => 'A', 'Ả' => 'A', 'Ã' => 'A', 'Ạ' => 'A',
        'Ă' => 'A', 'Ắ' => 'A', 'Ằ' => 'A', 'Ẳ' => 'A', 'Ẵ' => 'A', 'Ặ' => 'A',
        'Â' => 'A', 'Ấ' => 'A', 'Ầ' => 'A', 'Ẩ' => 'A', 'Ẫ' => 'A', 'Ậ' => 'A',

        // d
        'đ' => 'd',
        // D
        'Đ' => 'D',

        // e
        'é' => 'e', 'è' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
        'ê' => 'e', 'ế' => 'e', 'ề' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',

        // E
        'É' => 'E', 'È' => 'E', 'Ẻ' => 'E', 'Ẽ' => 'E', 'Ẹ' => 'E',
        'Ê' => 'E', 'Ế' => 'E', 'Ề' => 'E', 'Ể' => 'E', 'Ễ' => 'E', 'Ệ' => 'E',

        // i
        'í' => 'i', 'ì' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
        // I
        'Í' => 'I', 'Ì' => 'I', 'Ỉ' => 'I', 'Ĩ' => 'I', 'Ị' => 'I',

        // o
        'ó' => 'o', 'ò' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
        'ô' => 'o', 'ố' => 'o', 'ồ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
        'ơ' => 'o', 'ớ' => 'o', 'ờ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',

        // O
        'Ó' => 'O', 'Ò' => 'O', 'Ỏ' => 'O', 'Õ' => 'O', 'Ọ' => 'O',
        'Ô' => 'O', 'Ố' => 'O', 'Ồ' => 'O', 'Ổ' => 'O', 'Ỗ' => 'O', 'Ộ' => 'O',
        'Ơ' => 'O', 'Ớ' => 'O', 'Ờ' => 'O', 'Ở' => 'O', 'Ỡ' => 'O', 'Ợ' => 'O',

        // u
        'ú' => 'u', 'ù' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
        'ư' => 'u', 'ứ' => 'u', 'ừ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',

        // U
        'Ú' => 'U', 'Ù' => 'U', 'Ủ' => 'U', 'Ũ' => 'U', 'Ụ' => 'U',
        'Ư' => 'U', 'Ứ' => 'U', 'Ừ' => 'U', 'Ử' => 'U', 'Ữ' => 'U', 'Ự' => 'U',

        // y
        'ý' => 'y', 'ỳ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
        // Y
        'Ý' => 'Y', 'Ỳ' => 'Y', 'Ỷ' => 'Y', 'Ỹ' => 'Y', 'Ỵ' => 'Y',
    ],

    // Stopwords (English + Vietnamese)
    'stopwords' => [
        // English
        'the', 'and', 'for', 'with', 'this', 'that', 'from',
        'have', 'has', 'are', 'was', 'were', 'about', 'can',
        'could', 'would', 'should',

        // Vietnamese
        'xin', 'chào', 'cho', 'tôi', 'bạn', 'muốn', 'gì', 'này', 'kia',
        'với', 'về', 'sao', 'nào', 'bao', 'nhiêu', 'giá', 'là', 'mấy',
        'mình', 'một', 'những', 'của', 'trong', 'khi', 'được', 'nhờ',
        'giúp', 'hỏi', 'chi', 'các', 'là', 'thì', 'ở', 'đã', 'và', 'hay', 'ra',
    ],

    // Greetings (English + Vietnamese)
    'greetings' => [
        // English
        'hi', 'hello', 'hey', 'yo', 'sup',
        'good morning', 'good afternoon', 'good evening',

        // Vietnamese
        'xin chao', 'xin chào', 'chao', 'chào',
        'chao ban', 'chào bạn', 'alo', 'a lô',
    ],



    'language_terms' => [
        'vietnamese' => [
            'xin chA�o', 'chA�o', 'b���n', 'c��-a hA�ng', '�i���n tho���i', 'giA�', 'giA�p', 't�� v���n',
            'so sA�nh', 'mA�nh', 'xin chao', 'chao', 'ban', 'cua hang', 'dien thoai', 'gia', 'giup',
            'tu van', 'so sanh'
        ],
        'english' => [
            'hello', 'hi', 'hey', 'price', 'compare', 'detail', 'thanks', 'thank you', 'help', 'support',
            'product', 'shipping', 'laptop', 'phone', 'tablet', 'headphone', 'camera', 'under', 'any',
            'budget', 'recommend', 'options', 'best', 'show', 'list', 'search', 'find'
        ],
    ],

    'generic_keywords' => [
        // English
        'you', 'your', 'yours', 'ok', 'okay', 'hello', 'hi', 'hey',
        'are', 'am', 'is', 'was', 'were', 'do', 'does', 'did',
        'please', 'thanks', 'thank', 'help', 'support', 'info',
        'what', 'when', 'where', 'why', 'how', 'who', 'which',

        // Vietnamese
        'ban', 'bạn', 'toi', 'tôi', 'tao', 'mình', 'chao', 'chào',
        'xin', 'cam on', 'cảm ơn', 'giup', 'giúp', 'ho tro', 'hỗ trợ',
        'duoc', 'được', 'khong', 'không',
    ],
    'product_terms' => [
        'san pham', 'sanpham', 'mua', 'ban', 'gia', 'gia bao nhieu', 'bao nhieu',
        'khuyen mai', 'giam gia', 'uu dai', 'dat hang', 'gio hang', 'giao hang',
        'bao hanh', 'cua hang', 'shop', 'hang cong nghe', 'hang dien tu',
        'dien thoai', 'dienthoai', 'smartphone', 'phone', 'phones', 'mobile', 'mobile phone', 'mobile phones', 'cellphone', 'cellphones', 'laptop', 'may tinh',
        'may tinh bang', 'tablet', 'pc', 'desktop', 'man hinh', 'monitor',
        'tai nghe', 'tainghe', 'loa', 'phu kien', 'phukien', 'camera',
        'may anh', 'may in', 'printer', 'tivi', 'tv',
        'product', 'products', 'price', 'prices', 'buy', 'sell', 'order',
        'checkout', 'delivery', 'shipping', 'warranty', 'store', 'accessory', 'accessories',
    ],

    'brand_terms' => [
        'apple', 'iphone', 'ipad', 'macbook', 'samsung', 'oppo', 'xiaomi',
        'vivo', 'realme', 'asus', 'lenovo', 'hp', 'dell', 'acer', 'huawei',
        'sony', 'canon', 'nikon', 'lg', 'msi', 'vaio', 'panasonic',
    ],

    'detail_indicators' => [
        // English
        'detail', 'details', 'spec', 'specs', 'specification', 'specifications',
        'information', 'info', 'about',

        // Vietnamese
        'chi tiet', 'chi tiết', 'thong tin', 'thông tin', 'cau hinh', 'cấu hình', 'thông số','thong so',
    ]
];



