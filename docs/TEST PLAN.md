# KẾ HOẠCH KIỂM THỬ (TEST PLAN): MODULE CHATBOT AI (OpenCart)

---

## 1. Giới thiệu & Mục tiêu

Kế hoạch này nhằm mục đích kiểm tra và xác nhận (Verify & Validate) rằng module Chatbot AI cho OpenCart hoạt động đúng theo các yêu cầu chức năng đã được mô tả trong Tài liệu Phân tích Nghiệp vụ. Mục tiêu là đảm bảo chatbot cung cấp trải nghiệm tốt cho khách hàng và công cụ hữu ích cho quản trị viên.

---

## 2. Phạm vi Kiểm thử

* **Trong phạm vi (In-Scope):**
    * Tất cả các chức năng được liệt kê trong Phần 3 (A & B) của tài liệu nghiệp vụ.
    * Cài đặt, gỡ cài đặt, bật/tắt module.
    * Cấu hình và kết nối với 5 nhà cung cấp AI (OpenAI, Claude, Gemini, Cloudflare, Ollama).
    * Tương tác chatbot phía khách hàng (hỏi đáp, tìm kiếm, so sánh, gợi ý, giỏ hàng, đa ngôn ngữ).
    * Chức năng quản trị (thống kê, xem lịch sử chat).
    * Phân quyền Admin.
    * Tùy chỉnh giao diện cơ bản và gắn layout.
* **Ngoài phạm vi (Out-of-Scope):**
    * Kiểm thử "độ thông minh" hay chất lượng nội dung của bản thân các mô hình AI.
    * Kiểm thử các chức năng cốt lõi của OpenCart (thanh toán đầy đủ, quản lý đơn hàng sâu...).
    * Kiểm thử hiệu năng (Performance Testing) dưới tải nặng.
    * Kiểm thử xung đột với các module OpenCart khác (trừ khi có yêu cầu).

---

## 3. Chiến lược Kiểm thử

* **Kiểm thử Chức năng (Functional Testing):** Kiểm tra từng yêu cầu chức năng (FN-...) xem có hoạt động đúng như mô tả không.
* **Kiểm thử Tích hợp (Integration Testing):** Tập trung vào sự tương tác giữa chatbot với CSDL OpenCart và API của nhà cung cấp AI.
* **Kiểm thử Giao diện Người dùng (UI Testing):** Đảm bảo widget chat và trang admin hiển thị đúng, dễ sử dụng trên các thiết bị (desktop, mobile).
* **Kiểm thử Cấu hình (Configuration Testing):** Kiểm tra với từng nhà cung cấp AI và các tùy chọn cấu hình khác nhau.
* **Kiểm thử Bảo mật (Security Testing):** Kiểm tra phân quyền Admin cơ bản.

---

## 4. Môi trường Kiểm thử

* **Nền tảng:** OpenCart 4.x.
* **CSDL:** OpenCart đã có dữ liệu mẫu (sản phẩm, danh mục, thuộc tính, khách hàng, đơn hàng cũ nếu cần test lịch sử). Cần cấu hình ít nhất 2 ngôn ngữ (ví dụ: Tiếng Việt, Tiếng Anh) với dữ liệu sản phẩm tương ứng.
* **Nhà cung cấp AI:**
    * API Key hợp lệ (và không hợp lệ để test lỗi) cho OpenAI, Claude, Gemini, Cloudflare.
    * Một instance Ollama đang chạy (ví dụ: `http://localhost:11434`) với ít nhất 1 model đã tải.
* **Trình duyệt:** Chrome, Firefox (Desktop & Mobile).

---

## 5. Ca Kiểm thử (Test Cases)

### A. Chức năng cho Quản trị viên (Admin)

| ID          | Chức năng Nghiệp vụ     | Mô tả Test Case                                                                                                    | Kết quả Mong đợi                                                                        |
| :---------- | :---------------------- | :----------------------------------------------------------------------------------------------------------------- | :--------------------------------------------------------------------------------------- |
| **TC-ADM-01** | FN-ADM-01 (Cài/Gỡ)    | Cài đặt module qua Installer (`.ocmod.zip`).                                                                        | Cài đặt thành công, không lỗi.                                                          |
| **TC-ADM-02** | FN-ADM-01 (Cài/Gỡ)    | Gỡ module qua Installer & Modifications.                                                                            | Gỡ sạch sẽ, không ảnh hưởng web.                                                         |
| **TC-ADM-03** | FN-ADM-01 (Bật/Tắt)   | Vào `Extensions > Modules`, bật/tắt chatbot.                                                                      | Trạng thái module thay đổi tương ứng. Widget frontend ẩn/hiện theo trạng thái.          |
| **TC-ADM-04** | FN-ADM-01 (Phân quyền) | Đăng nhập bằng user Admin *không* có quyền `Access/Modify` cho module.                                              | Không thể truy cập trang cấu hình chatbot (Báo "Permission Denied").                     |
| **TC-ADM-05** | FN-ADM-02 (Cấu hình Provider) | Chọn từng Provider (OpenAI, Claude,...), điền thông tin kết nối (Key/ID/URL).                                 | Giao diện hiển thị đúng các ô nhập liệu cho từng provider.                              |
| **TC-ADM-06** | FN-ADM-03 (Lưu & Validate) | Chọn Cloudflare, bỏ trống `Account ID`, bấm Lưu.                                                                  | Báo lỗi "Account ID is required". Không lưu.                                            |
| **TC-ADM-07** | FN-ADM-03 (Test API - Thành công) | Cấu hình đúng Cloudflare (Key, ID, Model). Bấm "Test API".                                                  | Hiển thị "Kết nối thành công!".                                                           |
| **TC-ADM-08** | FN-ADM-03 (Test API - Thất bại) | Cấu hình Cloudflare với `API Key` sai. Bấm "Test API".                                                      | Hiển thị "Lỗi 401: Sai API Key" (hoặc lỗi tương tự).                                    |
| **TC-ADM-09** | FN-ADM-02 (System Prompt) | Nhập một lời dặn dài vào ô System Prompt. Lưu. Mở lại.                                                            | Lời dặn được lưu và hiển thị đúng.                                                      |
| **TC-ADM-10** | FN-ADM-03 (Gắn Layout)  | Vào `Design > Layouts`, chọn layout `Home`, thêm module chatbot vào `Content Bottom`.                               | Widget chat xuất hiện ở cuối trang chủ.                                                  |
| **TC-ADM-11** | FN-ADM-03 (Tùy chỉnh UI) | Chọn màu chủ đạo là "Red", icon là "robot". Lưu.                                                                  | Widget chat ngoài frontend đổi màu và icon tương ứng.                                    |
| **TC-ADM-12** | FN-ADM-04 (Thống kê)    | *Sau khi có nhiều lượt chat*, vào trang thống kê của module.                                                     | Hiển thị được các biểu đồ Top 10 sản phẩm hỏi/mua, Top tìm kiếm (dữ liệu có thể là giả lập ban đầu). |
| **TC-ADM-13** | FN-ADM-05 (Lịch sử Chat) | *Sau khi có nhiều lượt chat*, vào trang Lịch sử hội thoại.                                                     | Hiển thị danh sách các cuộc chat. Có thể bấm vào xem chi tiết nội dung chat. Có ô tìm kiếm/lọc. |

### B. Chức năng cho Khách truy cập (Frontend)

| ID          | Chức năng Nghiệp vụ         | Mô tả Test Case                                                                            | Kết quả Mong đợi                                                                        |
| :---------- | :-------------------------- | :----------------------------------------------------------------------------------------- | :--------------------------------------------------------------------------------------- |
| **TC-CUS-01** | FN-CUS-01 (Hiển thị)        | Mở trang web trên Desktop và Mobile.                                                        | Widget chat hiển thị đúng vị trí, không vỡ layout.                                     |
| **TC-CUS-02** | FN-CUS-01 (Gửi/Nhận)        | Mở widget, gõ "Xin chào", bấm gửi.                                                         | Bot trả lời (ví dụ: "Chào bạn...").                                                    |
| **TC-CUS-03** | FN-CUS-01 (Trạng thái)      | Gửi một câu hỏi tốn thời gian xử lý (ví dụ: "So sánh 2 SP").                                 | Widget hiển thị "đang soạn..." trong lúc chờ.                                           |
| **TC-CUS-04** | FN-CUS-02 (Hỏi SP)          | Chat: "Giá iPhone 16 Pro Max?".                                                             | Bot trả lời đúng giá, tồn kho (lấy từ CSDL).                                           |
| **TC-CUS-05** | FN-CUS-02 (Hỏi Chính sách)  | Chat: "Chính sách đổi trả?".                                                              | Bot trả lời dựa trên nội dung trang Information tương ứng.                             |
| **TC-CUS-06** | FN-CUS-03 (Ngữ cảnh trang)  | Mở trang SP "iPhone 16". Chat: "Máy này có màu gì?".                                        | Bot trả lời đúng các tùy chọn màu của iPhone 16.                                       |
| **TC-CUS-07** | FN-CUS-04 (Tìm kiếm)        | Chat: "Tìm laptop gaming Asus".                                                            | Bot liệt kê các sản phẩm laptop gaming của Asus.                                       |
| **TC-CUS-08** | FN-CUS-05 (So sánh)         | Chat: "So sánh iPhone 16 Pro và Samsung S25 Ultra".                                       | Bot trả về bảng so sánh thông số (từ CSDL) và đoạn đánh giá (từ AI).                    |
| **TC-CUS-09** | FN-CUS-06 (Gợi ý - Cross-sell) | Chat: "Thông tin iPhone 16".                                                             | Sau khi trả lời, bot gợi ý: "Bạn có muốn xem Ốp lưng cho iPhone 16 không?".             |
| **TC-CUS-10** | FN-CUS-07 (Thêm vào giỏ)    | Chat: "Thêm iPhone 16 256GB Đen vào giỏ".                                                 | Bot báo "Đã thêm vào giỏ". Kiểm tra icon giỏ hàng trên header thấy số lượng tăng.        |
| **TC-CUS-11** | FN-CUS-07 (Xem giỏ)         | Chat: "Xem giỏ hàng".                                                                     | Bot liệt kê các sản phẩm trong giỏ và tổng tiền.                                         |
| **TC-CUS-12** | FN-CUS-07 (Thanh toán)      | Chat: "Thanh toán".                                                                       | Bot cung cấp link dẫn đến trang `/checkout`.                                            |
| **TC-CUS-13** | FN-CUS-08 (Đa ngôn ngữ)    | Chuyển ngôn ngữ website sang Tiếng Anh. Chat: "Hello".                                    | Bot trả lời bằng Tiếng Anh.                                                              |
| **TC-CUS-14** | FN-CUS-08 (Đa ngôn ngữ - SP) | Đang ở Tiếng Anh, chat: "Price of iPhone 16?".                                             | Bot trả lời giá và thông tin SP bằng Tiếng Anh (lấy từ `product_description` `language_id=2`). |

---

## 6. Tiêu chí Dừng/Hoàn thành (Exit Criteria)

* 100% các ca kiểm thử P1 (Ưu tiên Cao - Critical) phải PASS.
* 95% tổng số ca kiểm thử phải PASS.
* Không còn lỗi nghiêm trọng (blocker) hoặc lỗi làm sai lệch dữ liệu nào chưa được giải quyết.
* Tất cả các ca kiểm thử về cấu hình 5 nhà cung cấp AI đều PASS.