## Tuần 5 — Cập nhật tiền tệ thời gian thực, đồng bộ DB và tự động đổi API Key

Thời hạn: (24/11/2025 - 28/11/2025)

### Mục tiêu tuần

- Cập nhật bảng quy đổi tiền tệ trong database theo thời gian thực (hoặc gần thời gian thực) với caching và fallback.
- Chỉnh sửa chatbot để dùng cấu trúc database mới (`itxeasy`) — đồng bộ tên bảng/kolumn và logic chuyển đổi tiền tệ.
- Triển khai cơ chế tự động chuyển API Key (rotating keys) khi key đang dùng bị giới hạn lượt (quota exhausted) hoặc trả lỗi giới hạn tốc độ.

### Danh sách công việc

1. Thiết lập bảng `itxchatbot_currency_rates` và cơ chế cập nhật
2. Tích hợp nguồn tỉ giá tin cậy (API) + caching và job cập nhật định kỳ
3. Sửa các hàm chuyển đổi tiền tệ để dùng bảng mới
4. Đồng bộ chatbot với schema `itxeasy` (bảng và field name thay đổi)
5. Implement hỗ trợ rotating API keys: bảng quản lý, logic chuyển key, đánh dấu exhausted
6. Cập nhật Admin UI để quản lý tỉ giá và API keys
7. Test tích hợp end-to-end và viết hướng dẫn vận hành

---

### Chi tiết công việc & phases

#### 1) Bảng quy đổi tiền tệ thời gian thực

Goal: Có bảng trong DB lưu tỉ giá tạm thời, thời gian cập nhật và nguồn, để các hàm conversion đọc nhanh mà không phụ thuộc realtime call cho mỗi request.

Phase A — Schema & Migration
- Tạo migration/SQL để thêm bảng `itxchatbot_currency_rates` (hoặc `oc_itxchatbot_currency_rates`) với cột:
  - `currency_code` varchar(8) PRIMARY KEY
  - `rate_to_usd` decimal(24,12) NOT NULL
  - `decimal_places` tinyint NOT NULL DEFAULT 2
  - `symbol_left` varchar(8) NULL
  - `symbol_right` varchar(8) NULL
  - `source` varchar(64) NULL
  - `last_updated` datetime NOT NULL
  - `is_active` tinyint(1) DEFAULT 1
- Thêm index trên `last_updated` nếu cần cho thống kê.

Phase B — Import & Backfill
- Viết script PHP console/cron `scripts/update_currency_rates.php`:
  - Gọi API nguồn (ví dụ: exchangeratesapi, openexchangerates, hoặc Google finance scraping như tuần trước)
  - Bình thường hóa dữ liệu về USD base (tỷ giá là 1 USD = X target), lưu `rate_to_usd` tương ứng
  - Lưu `source` và `last_updated`
- Chạy backfill một lần để populate tất cả currencies cần thiết (USD, VND, EUR, GBP, CNY, INR, AUD, HKD)

Phase C — Caching & Frequency
- Đặt cache lifetimes: cập nhật chính (cron) mỗi 15 phút; caching ứng dụng (memory/static) per process per-request.
- Nếu API nguồn thất bại, fallback dùng `oc_currency` giá cũ; log sự kiện.

Files to add/modify:
- `install/migrations/XXXX_create_currency_rates.sql`
- `system/library/itxchatbot/currency_updater.php` (helper)
- `scripts/update_currency_rates.php` (cron runner)


#### 2) Chỉnh sửa chatbot theo database mới (`itxeasy`)

Goal: Đảm bảo tất cả hàm chuyển đổi tiền tệ và truy vấn product/context đọc từ schema mới "itxeasy" (tên bảng/cột khác) mà bạn đã chuẩn hóa.

Phase A — Audit schema
- Liệt kê bảng/field thay đổi giữa schema cũ và `itxeasy` (ví dụ: `product`, `product_description`, `currency`, `setting` tên khác? ).

Phase B — Refactor helpers
- Sửa các hàm tham chiếu tới tỉ giá / currency trong:
  - `system/library/itxchatbot/helpers/context_helpers.php`
  - `system/library/itxchatbot/helpers/text_helpers.php`
  - `system/library/itxchatbot/chatbot_api.php` (nơi build context và format price)
- Thay logic đọc từ `oc_currency` sang `itxchatbot_currency_rates` khi có dữ liệu hiện hành.

Phase C — Compatibility layer
- Thêm lớp adapter: `itxchatbot_currency_source_adapter($db)` trả struct đồng nhất để các hàm cũ dùng cùng interface.
- Giữ fallback đọc từ `oc_currency` nếu bảng mới chưa có dữ liệu.

Files to update:
- `system/library/itxchatbot/helpers/context_helpers.php`
- `system/library/itxchatbot/helpers/text_helpers.php`
- `system/library/itxchatbot/chatbot_api.php`


#### 3) Tự động đổi API Key (Rotating / Auto-failover)

Goal: Khi provider trả lỗi quota/rate limit cho 1 API key, hệ thống tự động ghi lại trạng thái key bị exhausted, chuyển sang key tiếp theo ưu tiên, tái thử request mà không cần can thiệp thủ công.

Phase A — DB / Admin
- Tạo/đảm bảo tồn tại bảng `oc_itxchatbot_api_keys` có cột:
  - `api_key_id` int PK
  - `name` varchar
  - `provider` varchar
  - `model` varchar
  - `api_key` text
  - `priority` int
  - `is_active` tinyint
  - `is_exhausted` tinyint
  - `last_error` text
  - `last_used_at` datetime
- Tạo admin UI cho CRUD keys, prioritize, test, toggle is_exhausted

Phase B — Client/Runtime
- Cập nhật `system/library/itxchatbot/rotating_ai_client.php` (hoặc tương tự) để:
  - Lấy danh sách keys ordered by `priority, api_key_id` nơi `is_active=1 AND is_exhausted=0`
  - Khi call thất bại với lỗi đoán là quota/rate-limit, gọi endpoint note/mark exhausted:
    - `itxchatbot_mark_api_key_exhausted($db, $table, $api_key_id, $errorMessage);`
  - Nếu lỗi tạm thời (500, timeout) chỉ note last_error và `last_used_at` nhưng không mark exhausted
  - Tự thử key tiếp theo trong vòng lặp, tối đa N thử (ví dụ 3)
- Cập nhật `ai_client.php` để ném lỗi đặc thù nếu provider trả quota error (dựa vào message/code)

Phase C — Logging & Alerts
- Ghi log khi key bị exhausted; gửi email/SMS webhook nếu tất cả keys exhausted

Files to update:
- `system/library/itxchatbot/rotating_ai_client.php`
- `system/library/itxchatbot/ai_client.php`
- `system/library/itxchatbot/chatbot_api.php` (vòng chọn key + update note)
- Admin templates: `admin/view/template/module/itxchatbot.twig` (quản lý keys)


#### 4) Test, QA, deploy

- Unit tests cho:
  - `itxchatbot_convert_to_usd()` đọc từ bảng mới
  - Logic chọn key khi key 1 trả quota error
- Integration tests:
  - Cron runner cập nhật bảng rates thành công
  - Chatbot trả đúng giá format theo currency user
  - Khi key 1 exhausted, request tiếp tục thành công với key 2
- Manual tests:
  - Thử request hiển thị product prices ở VND/GBP/EUR
  - Mô phỏng lỗi quota response để kiểm tra auto-rotate


### Kiến trúc & luồng xử lý (high-level)

1. Cron `update_currency_rates.php` (15 phút)
   - Gọi external exchange API → cập nhật `itxchatbot_currency_rates`
   - Nếu nguồn thất bại, giữ rate cũ và log warning

2. Chatbot runtime
   - Khi cần format/convert giá: đọc từ `itxchatbot_currency_rates` (in-memory cache per process)
   - Nếu currency không tồn tại trong bảng, fallback sang `oc_currency`

3. AI Request
   - `chatbot_api.php` build candidate keys từ `oc_itxchatbot_api_keys`
   - Thử từng key: nếu lỗi quota → mark exhausted, ghi last_error, thử key tiếp
   - Nếu tất cả fail → báo lỗi kỹ thuật


### Files chính thay đổi

- New: `install/migrations/XXXX_create_currency_rates.sql`
- New: `system/library/itxchatbot/currency_updater.php`
- New: `scripts/update_currency_rates.php`
- Modified: `system/library/itxchatbot/helpers/context_helpers.php`
- Modified: `system/library/itxchatbot/helpers/text_helpers.php`
- Modified: `system/library/itxchatbot/chatbot_api.php`
- Modified: `system/library/itxchatbot/rotating_ai_client.php`
- Modified: `system/library/itxchatbot/ai_client.php`
- Modified: `admin/view/template/module/itxchatbot.twig` (API keys & rates management)


### Tiêu chí nghiệm thu (Acceptance)

- ✅ Bảng `itxchatbot_currency_rates` tồn tại và được populate tự động sau cron đầu tiên
- ✅ Các endpoint đổi tiền trả giá theo currency user yêu cầu/định dạng đúng decimal & symbol
- ✅ Nếu nguồn exchange API tạm thời down, hệ thống fallback an toàn sang `oc_currency` và log
- ✅ Khi một API key bị giới hạn, hệ thống mark `is_exhausted=1` và tự chuyển sang key khác, request tiếp tục thành công (không cần can thiệp thủ công)
- ✅ Admin có thể bật/tắt và đánh dấu key exhausted bằng UI, và xem last_error/last_used_at
- ✅ Unit & integration tests chạy thành công cho các hàm mới


### Hướng dẫn triển khai nhanh (Dev → Prod)

- Thiết lập migration để tạo `itxchatbot_currency_rates` và `oc_itxchatbot_api_keys`
- Cấu hình cron (Windows Task Scheduler / Linux cron) để chạy `scripts/update_currency_rates.php` mỗi 15 phút
- Triển khai code thay đổi, chạy migration, backfill rates
- Trong Admin: thêm API keys (dạng ưu tiên), bật `is_active`
- Quan sát logs trong 1-2 giờ để đảm bảo không có regression


### Ghi chú & rủi ro

- Nguồn exchange rate miễn phí có giới hạn: cần kiểm soát tần suất gọi, cache tốt
- Khi sử dụng nhiều provider cho rates, đảm bảo mapping base currency nhất quán (chọn USD base)
- Việc auto-mark exhausted cần chính xác; tránh mark nhầm do transient errors — chỉ mark khi lỗi rõ ràng (HTTP 429, hoặc error message khẳng định quota)


---