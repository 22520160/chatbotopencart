# ITX AI Chatbot - Trợ Lý Thông Minh cho OpenCart

Extension chatbot AI cho OpenCart cung cấp hỗ trợ khách hàng thông minh sử dụng các API AI bên ngoài (OpenAI, Claude, Gemini, Cloudflare, Ollama). Chatbot truy vấn trực tiếp cơ sở dữ liệu OpenCart để cung cấp phản hồi có ngữ cảnh cho các câu hỏi của khách hàng.

---

## Lưu ý trước khi cài đặt

- Trong thư mục `itxchatbot` hiện tại đã có folder `itxchatbot.ocmod.zip`, bạn chỉ cần sử dụng file đó.
- Nếu bạn muốn chỉnh sửa code và tạo lại extension, hãy lưu ý vẫn phải đặt tên file là `itxchatbot.ocmod.zip`.
- Khi nén lại extension, đảm bảo bạn chỉ chọn thư mục `admin`, `catalog`, `system` và file `install.json`. Hoặc khi bạn tải code từ github về thì vẫn phải giải nén ra sau đó nén lại các thư mục và file trên, đổi lại đúng tên.

## 1. Cài Đặt

Sau khi vào trang /admin (hoặc /quantri)

1. Vào **Extensions → Installer**
2. Upload gói extension
3. Vào **Extensions → Extensions → Modules**
4. Tìm "AI Chatbot - Intelligent Assistant" và click **Install**
5. Click **Edit** để cấu hình extension

**Quan Trọng**: Sau khi bật extension, bạn cần thêm nó vào layout:

1. Vào **Design → Layouts**
2. Chọn **Edit layout Home**
3. Ở vị trí **Content Bottom**, thêm module "AI Chatbot - Intelligent Assistant"
4. Click **Save**

---

## 2. Cấu Trúc File

```
extension/itxchatbot/
├── admin/
│   ├── controller/
│   │   └── module/
│   │       └── itxchatbot.php                    # Admin controller - quản lý cấu hình
│   ├── language/
│   │   ├── en-gb/
│   │   │   └── module/
│   │   │       └── itxchatbot.php                # English language file
│   │   └── vi-vn/
│   │       └── module/
│   │           └── itxchatbot.php                # Vietnamese language file
│   ├── model/
│   │   └── extension/
│   │       └── itxchatbot/
│   │           └── chat.php                      # Admin model - database operations
│   └── view/
│       ├── javascript/
│       │   └── itxchatbot.js                     # Admin JavaScript - dynamic UI
│       ├── stylesheet/
│       │   └── itxchatbot.css                    # Admin styles
│       └── template/
│           └── module/
│               └── itxchatbot.twig               # Admin template - configuration UI
│
├── catalog/
│   ├── controller/
│   │   └── module/
│   │       └── itxchatbot.php                    # Frontend controller - widget rendering
│   ├── language/
│   │   ├── en-gb/
│   │   │   └── module/
│   │   │       └── itxchatbot.php                # English frontend language
│   │   └── vi-vn/
│   │       └── module/
│   │           └── itxchatbot.php                # Vietnamese frontend language
│   ├── model/
│   │   └── extension/
│   │       └── itxchatbot/
│   │           └── chat.php                      # Frontend model - chat operations
│   └── view/
│       ├── javascript/
│       │   └── itxchatbot.js                     # Frontend JavaScript - chat logic
│       ├── stylesheet/
│       │   └── itxchatbot.css                    # Frontend styles - chat UI
│       └── template/
│           └── module/
│               └── itxchatbot.twig               # Frontend template - chat widget
│
├── system/
│   └── library/
│       └── itxchatbot/
│           ├── ai_client.php                     # Universal AI client - provider integration
│           ├── chatbot_api.php                   # Main API endpoint - request handling
│           ├── database_context.php              # Context dispatcher - intent routing
│           ├── test_api.php                      # API testing endpoint
│           └── helpers/
│               ├── context_helpers.php           # Database query builders
│               ├── intent_helpers.php            # Intent detection logic
│               ├── text_helpers.php              # Text processing utilities
│               └── text_utils_map.php            # Keyword mappings
│
├── install.json                                  # Extension metadata - OpenCart installer
└── README.md                                     # Documentation
```

### 2.1 Chi Tiết Components

#### Core System Files

- **`ai_client.php`** (217 lines)
  - Universal AI client hỗ trợ 5 providers (OpenAI, Claude, Gemini, Cloudflare Workers AI, Ollama)
  - Provider initialization và authentication
  - Request formatting và response parsing
  - Error handling và retry logic

- **`chatbot_api.php`** (1,070 lines)
  - Main API endpoint xử lý POST requests từ frontend
  - Session management và message history
  - Database context integration
  - Routing requests đến appropriate AI provider
  - Response streaming support
  - Message storage và retrieval

- **`database_context.php`** (72 lines)
  - Core dispatcher cho context building
  - Intent detection và routing
  - Language detection (Vietnamese/English)
  - Context builder delegation
  - Imports helper modules

- **`test_api.php`**
  - API connection testing cho admin panel
  - Provider configuration validation
  - Response format verification

#### Helper Modules

- **`helpers/context_helpers.php`**
  - Database query builders cho từng intent type
  - Product search và filtering
  - Category và manufacturer queries
  - Store information retrieval
  - Contact information builders
  - Promotion và special price queries

- **`helpers/intent_helpers.php`**
  - Intent detection logic
  - Keyword matching algorithms
  - Request type classification:
    - Greeting detection
    - Contact info requests
    - Product search queries
    - Category browsing
    - New products inquiry
    - Promotion requests
    - Product comparison
    - Detailed product info

- **`helpers/text_helpers.php`**
  - Text processing utilities
  - Language detection (Vietnamese/English)
  - Keyword extraction
  - Text normalization
  - Vietnamese diacritic handling
  - Price và currency formatting

- **`helpers/text_utils_map.php`**
  - Keyword mappings cho intent detection
  - Vietnamese và English vocabulary
  - Synonym lists
  - Category aliases
  - Common product terms

#### Admin Components

- **`admin/controller/module/itxchatbot.php`**
  - Configuration management
  - Settings persistence
  - Provider model lists
  - API connection testing
  - Permission validation

- **`admin/view/template/module/itxchatbot.twig`**
  - Multi-tab interface (General, AI Config, Appearance)
  - Dynamic form fields per provider
  - API testing UI
  - Configuration preview

- **`admin/view/javascript/itxchatbot.js`**
  - Dynamic field toggling based on provider selection
  - AJAX API testing
  - Form validation
  - Real-time configuration preview

- **`admin/model/extension/itxchatbot/chat.php`**
  - Database schema management
  - Configuration storage
  - Message history queries

#### Frontend Components

- **`catalog/controller/module/itxchatbot.php`**
  - Widget rendering
  - Configuration loading
  - AJAX endpoint routing
  - Session initialization

- **`catalog/view/template/module/itxchatbot.twig`**
  - Responsive chat widget
  - Message display
  - Input handling
  - Theme và position customization

- **`catalog/view/javascript/itxchatbot.js`**
  - Chat interface logic
  - Message sending/receiving
  - Typing indicators
  - Auto-scrolling
  - Session management
  - Error handling

- **`catalog/model/extension/itxchatbot/chat.php`**
  - Message retrieval
  - Session management
  - User context loading

---

## 3. Kiến Trúc Hệ Thống

### 3.1 Tổng Quan Kiến Trúc

```
┌─────────────────────────────────────────────────────────────────┐
│                         User Interface                           │
│  ┌──────────────────────┐         ┌──────────────────────┐     │
│  │   Admin Panel        │         │   Chat Widget        │     │
│  │   (Configuration)    │         │   (Customer UI)      │     │
│  └──────────┬───────────┘         └──────────┬───────────┘     │
└─────────────┼──────────────────────────────────┼────────────────┘
              │                                  │
              │                                  │
┌─────────────▼──────────────────────────────────▼────────────────┐
│                    OpenCart Framework                            │
│  ┌──────────────────────┐         ┌──────────────────────┐     │
│  │  Admin Controller    │         │  Catalog Controller  │     │
│  │  • Config Management │         │  • Widget Rendering  │     │
│  │  • Settings Storage  │         │  • AJAX Handling     │     │
│  └──────────┬───────────┘         └──────────┬───────────┘     │
└─────────────┼──────────────────────────────────┼────────────────┘
              │                                  │
              │                                  │
┌─────────────▼──────────────────────────────────▼────────────────┐
│                   System Library Layer                           │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │                    chatbot_api.php                        │  │
│  │  • Request Handler      • Session Manager                │  │
│  │  • Message History      • Response Builder               │  │
│  └───────────┬──────────────────────────────┬────────────────┘  │
│              │                              │                   │
│  ┌───────────▼──────────┐     ┌────────────▼──────────────┐   │
│  │  database_context.php │     │     ai_client.php         │   │
│  │  • Intent Detection   │     │  • Provider Manager       │   │
│  │  • Context Building   │     │  • API Communication      │   │
│  │  • Helper Routing     │     │  • Response Parsing       │   │
│  └───────────┬──────────┘     └────────────┬──────────────┘   │
│              │                              │                   │
│  ┌───────────▼──────────────────────────────┘                   │
│  │              Helper Modules                                  │
│  │  ┌────────────────┐  ┌────────────────┐                    │
│  │  │ context_helpers│  │ intent_helpers │                    │
│  │  │ • DB Queries   │  │ • Intent Match │                    │
│  │  └────────────────┘  └────────────────┘                    │
│  │  ┌────────────────┐  ┌────────────────┐                    │
│  │  │  text_helpers  │  │text_utils_map  │                    │
│  │  │ • Processing   │  │ • Keywords     │                    │
│  │  └────────────────┘  └────────────────┘                    │
│  └──────────────────────────────────────────────────────────┘  │
└─────────────┬────────────────────────────────┬─────────────────┘
              │                                │
              │                                │
┌─────────────▼───────────────┐  ┌────────────▼─────────────────┐
│   OpenCart Database         │  │   External AI Providers      │
│   • Products                │  │   • OpenAI (GPT)             │
│   • Categories              │  │   • Anthropic (Claude)       │
│   • Store Info              │  │   • Google (Gemini)          │
│   • Customers               │  │   • Cloudflare Workers AI    │
│   • Orders                  │  │   • Ollama (Self-hosted)     │
└─────────────────────────────┘  └──────────────────────────────┘
```

### 3.2 Data Flow - Chat Request Processing

```
1. User Input
   │
   ├──> [Frontend JavaScript]
   │    • Capture message
   │    • Show typing indicator
   │    • Send AJAX request
   │
2. Request Routing
   │
   ├──> [catalog/controller]
   │    • Validate session
   │    • Load configuration
   │    • Forward to API
   │
3. API Processing
   │
   ├──> [chatbot_api.php]
   │    • Receive POST data
   │    • Validate request
   │    • Load message history
   │    │
   │    ├──> [database_context.php]
   │    │    • Detect language
   │    │    • Detect intent
   │    │    • Route to helper
   │    │    │
   │    │    ├──> [intent_helpers.php]
   │    │    │    • Analyze message
   │    │    │    • Match keywords
   │    │    │    • Return intent type
   │    │    │
   │    │    ├──> [context_helpers.php]
   │    │    │    • Build SQL queries
   │    │    │    • Execute queries
   │    │    │    • Format results
   │    │    │    • Extract filters from text_helpers
   │    │    │
   │    │    └──> [Return context array]
   │    │
   │    ├──> [Build AI prompt with context]
   │    │
   │    ├──> [ai_client.php]
   │    │    • Select provider
   │    │    • Format request
   │    │    • Send API call
   │    │    • Parse response
   │    │
   │    ├──> [Store message history]
   │    │
   │    └──> [Return JSON response]
   │
4. Response Rendering
   │
   └──> [Frontend JavaScript]
        • Parse response
        • Render message
        • Update UI
        • Enable input
```

### 3.3 Intent Detection Flow

```
User Message
     │
     ├──> [database_context.php::buildDatabaseContext()]
     │    
     ├──> Greeting Check
     │    └──> itxchatbot_is_greeting()
     │         └──> Return greeting context
     │
     ├──> Intent Detection
     │    └──> itxchatbot_detect_intent()
     │         ├──> Check keywords in text_utils_map
     │         ├──> Match patterns
     │         └──> Return intent type:
     │              • 'contact' - Contact info requests
     │              • 'category_group' - Browse categories
     │              • 'new_products' - Latest products
     │              • 'promotion' - Deals và discounts
     │              • 'compare' - Product comparison
     │              • 'detail' - Specific product info
     │              • 'search' - General search (default)
     │
     └──> Context Building
          └──> Route to appropriate helper:
               ├──> itxchatbot_build_contact_context()
               ├──> itxchatbot_build_category_group_context()
               ├──> itxchatbot_build_new_products_context()
               ├──> itxchatbot_build_promotion_context()
               ├──> itxchatbot_build_comparison_context()
               ├──> itxchatbot_build_detail_context()
               └──> itxchatbot_build_search_context()
                    └──> Returns formatted context array
```

### 3.4 AI Provider Integration

```
[ai_client.php]
     │
     ├──> Constructor
     │    └──> initializeProvider()
     │         ├──> Set base_url
     │         ├──> Set headers
     │         └──> Configure authentication
     │
     ├──> sendMessage($messages, $system_prompt)
     │    │
     │    ├──> Format request per provider:
     │    │    ├──> OpenAI: standard chat format
     │    │    ├──> Claude: messages format
     │    │    ├──> Gemini: contents format
     │    │    ├──> Cloudflare: compatible format
     │    │    └──> Ollama: standard format
     │    │
     │    ├──> cURL request
     │    │    ├──> Set timeout
     │    │    ├──> Set SSL options
     │    │    └──> Execute
     │    │
     │    └──> Parse response:
     │         ├──> Extract message content
     │         ├──> Handle errors
     │         └──> Return formatted response
     │
     └──> testConnection()
          └──> Simple test message
               └──> Validate response
```

### 3.5 Database Schema

```sql
-- Message History Table
CREATE TABLE oc_itxchatbot_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(128) NOT NULL,
    customer_id INT NULL,
    role ENUM('user', 'assistant', 'system'),
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_customer (customer_id)
);

-- Extension Settings
-- Stored in OpenCart's standard oc_setting table
-- Key prefix: 'module_itxchatbot_'
-- Settings:
--   • module_itxchatbot_status
--   • module_itxchatbot_api_provider
--   • module_itxchatbot_api_key
--   • module_itxchatbot_model
--   • module_itxchatbot_welcome_message
--   • module_itxchatbot_system_prompt
--   • module_itxchatbot_position
--   • module_itxchatbot_theme
--   • module_itxchatbot_icon
--   • etc.
```

### 3.6 Security Measures

- **API Key Protection**: Keys stored encrypted trong database
- **Input Validation**: Sanitize tất cả user inputs trước khi processing
- **SQL Injection Prevention**: Prepared statements và mysqli_real_escape_string
- **XSS Prevention**: Output escaping trong templates
- **CSRF Protection**: OpenCart token validation
- **Rate Limiting**: Session-based request throttling
- **Error Handling**: Generic error messages, detailed logs server-side

### 3.7 Performance Optimization

- **Database Context**: 
  - Chỉ query khi cần thiết
  - Limit results (default 20 items)
  - Indexed queries cho speed
  
- **API Calls**:
  - Timeout settings (30s default)
  - Retry logic cho failed requests
  - Response caching potential
  
- **Frontend**:
  - Lazy load chat widget
  - Minimize DOM operations
  - Efficient event handling
  - CSS transitions thay vì JavaScript animations

---

## 4. Cấu Trúc Chatbot và Interface

Extension có giao diện admin được chia thành 3 tab chính để quản lý các khía cạnh khác nhau của chatbot:

### 4.1 Tab "General Settings"

**Mục đích**: Cấu hình cơ bản và trạng thái hoạt động

**Các tùy chọn chính**:

- **Status**: Bật/tắt chatbot trên website
- **Welcome Message**: Tin nhắn chào đầu tiên khi khách hàng mở chatbot

### 4.2 Tab "AI Configuration"

**Mục đích**: Cấu hình AI provider và model

**Các tùy chọn chính**:

- **AI Provider**: Chọn nhà cung cấp AI (OpenAI, Claude, Gemini, Cloudflare Workers AI, Ollama)
- **API Key**: Khóa API cho provider được chọn (không cần cho Ollama)
- **Cloudflare Account ID**: ID tài khoản Cloudflare (chỉ cho Cloudflare Workers AI)
- **Ollama Server URL**: URL server Ollama (chỉ cho Ollama)
- **AI Model**: Chọn model AI phù hợp từ danh sách available models
- **Test API Connection**: Button kiểm tra kết nối với AI provider
- **System Prompt**: Tùy chỉnh system prompt để định hình personality và behavior của AI

### 4.3 Tab "Appearance"

**Mục đích**: Tùy chỉnh giao diện và hiển thị chatbot

**Các tùy chọn chính**:

- **Position**: Vị trí hiển thị chatbot (Bottom Right, Bottom Left, Top Right, Top Left)
- **Theme**: Màu sắc theme (Blue, Green, Red, Purple, Dark)
- **Icon**: Icon hiển thị cho nút chatbot (Comments, Support, Chat, Robot, Question)

---

## 5. Cấu Hình Provider

1. Vào **Admin → Extensions → Modules → AI Chatbot**
2. Chọn **AI Configuration** tab
3. Chọn **AI Provider** từ dropdown
4. Điền thông tin cần thiết:
   - **API Key** (trừ Ollama)
   - **Cloudflare Account ID** (chỉ cho Cloudflare)
   - **Ollama Server URL** (chỉ cho Ollama)
5. Chọn **AI Model** phù hợp
6. Click **Test API Connection** để kiểm tra
7. **Save** configuration

---

## 6. AI Providers Hỗ Trợ

Extension hỗ trợ nhiều nhà cung cấp AI khác nhau, mỗi provider có đặc điểm và yêu cầu riêng:

### 6.1 OpenAI (GPT)

- **Models**: GPT-5, GPT-4o, GPT-4o Mini, GPT-4.1
- **API Key**: Bắt buộc (lấy tại https://platform.openai.com)
- **Đặc điểm**: Hiệu suất cao, phản hồi nhanh, hỗ trợ tiếng Việt tốt
- **Chi phí**: Trả theo usage (token-based pricing)

### 6.2 Anthropic Claude

- **Models**: Claude 4.5 Sonnet, Claude 4 Sonnet, Claude 4.1 Opus, Claude 3 Opus, Claude 3.5 Haiku
- **API Key**: Bắt buộc (lấy tại https://console.anthropic.com)
- **Đặc điểm**: Reasoning mạnh, xử lý văn bản dài, an toàn cao
- **Chi phí**: Trả theo usage

### 6.3 Google Gemini

- **Models**: Gemini 2.5 Pro, Gemini 2.5 Flash, Gemini Flash Latest
- **API Key**: Bắt buộc (lấy tại https://aistudio.google.com)
- **Đặc điểm**: Tích hợp tốt với Google services, multimodal
- **Chi phí**: Free tier có sẵn, sau đó trả theo usage

### 6.4 Cloudflare Workers AI

- **Models**: Llama 3.1 8B/70B, Microsoft Phi-2, Qwen 1.5 14B, Mistral 7B
- **API Key**: Bắt buộc (lấy tại https://dash.cloudflare.com/profile/api-tokens)
- **Account ID**: Bắt buộc (lấy tại https://dash.cloudflare.com)
- **Đặc điểm**: Edge computing, latency thấp, giá cả cạnh tranh
- **Chi phí**: Rất rẻ, phù hợp cho volume lớn

### 6.5 Ollama (Local/Self-hosted)

- **Models**: Llama 3 Latest, Llama 2 Latest (tùy thuộc server setup)
- **API Key**: Không cần
- **Server URL**: Cấu hình endpoint của Ollama server
- **Setup**: Tải và cài đặt tại https://ollama.ai
- **Đặc điểm**:
  - Hoàn toàn miễn phí
  - Dữ liệu không rời khỏi server của bạn
  - Hỗ trợ Tailscale cho remote access
  - Cần hardware mạnh để chạy models
