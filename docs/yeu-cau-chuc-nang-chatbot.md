# TÀI LIỆU PHÂN TÍCH NGHIỆP VỤ: MODULE CHATBOT AI (OpenCart)

---

## 1. Giới thiệu & Mục tiêu nghiệp vụ 

Dự án này nhằm xây dựng một module Chatbot AI (Trợ lý ảo) tích hợp sâu vào nền tảng OpenCart. Chatbot đóng vai trò là một nhân viên bán hàng 24/7, có khả năng hiểu ngôn ngữ tự nhiên để hỗ trợ khách hàng và tăng doanh thu. 

* **Tăng chuyển đổi:** Tư vấn, gợi ý, so sánh sản phẩm và hỗ trợ đưa sản phẩm vào giỏ hàng, giảm tỷ lệ bỏ trang. 
* **Thu thập dữ liệu:** Cung cấp cho Admin các thống kê giá trị về nhu cầu và các sản phẩm mà khách hàng quan tâm. 
* **Vận hành linh hoạt:** Cho phép Admin tùy chọn nhà cung cấp AI (OpenAI, Cloudflare, Ollama...) để tối ưu chi phí và hiệu năng. 
* **Chuẩn hóa thông tin:** Đảm bảo mọi câu trả lời về sản phẩm đều được lấy trực tiếp từ CSDL OpenCart, tránh sai lệch. 

---

## 2. Tác nhân & Vai trò

| Tác nhân | Vai trò và Trách nhiệm |
| :--- | :--- |
| Khách truy cập (Customer) | Người dùng cuối. Tương tác với chatbot để tìm kiếm, hỏi đáp, so sánh, và thêm hàng vào giỏ.  |
| Quản trị viên (Admin) | Chủ cửa hàng. Cấu hình AI, tùy chỉnh giao diện, giám sát lịch sử chat và xem thống kê.  |
| Hệ thống OpenCart (CSDL) | "Nguồn sự thật" (Source of Truth). Cung cấp toàn bộ dữ liệu (sản phẩm, danh mục, chính sách, tồn kho, giá).  |
| Nhà cung cấp AI (Provider) | "Bộ não" (ví dụ: Gemini, Cloudflare). Xử lý ngôn ngữ, đưa ra đánh giá, và tạo câu trả lời.  |

---

## 3. Phân tích Chức năng

### A. Chức năng cho Khách truy cập (Frontend) 

Đây là các chức năng và trải nghiệm mà khách hàng tương tác trực tiếp.

#### 01: Giao diện & Tương tác cơ bản
* **Hiển thị Widget:** Hiển thị một biểu tượng (icon) chat ở góc màn hình, tương thích trên cả máy tính và điện thoại (responsive).
* **Gửi & Nhận:** Khách hàng có thể mở widget, gõ câu hỏi, bấm gửi và nhận câu trả lời trong thời gian thực.

#### 02: Hỏi đáp Thông tin (Lấy từ CSDL)
* **Hỏi về Sản phẩm:**
    * *Kịch bản:* Khách hỏi: "iPhone 16 Pro Max giá bao nhiêu?" hoặc "Shop có bán iPhone 16 không?".
    * *Yêu cầu:* Bot phải truy vấn CSDL OpenCart, trả lời chính xác Tên, Giá, Tồn kho, và các Thuộc tính cơ bản (ví dụ: "Dạ có, iPhone 16 Pro Max giá 30.000.000đ, hiện còn hàng...").

#### 03: Chat Thông minh (Theo ngữ cảnh) 
* **Ngữ cảnh trang:** Bot phải hiểu ngữ cảnh hiện tại của khách hàng dựa trên trang họ đang xem.
    * *Kịch bản:* Khách hàng đang xem trang "iPhone 16". Khách mở chat và hỏi "Máy này giá bao nhiêu?". 
    * *Yêu cầu:* Bot phải tự động hiểu "máy này" là "iPhone 16" (dựa vào `product_id` trên URL) và trả lời ngay. 

#### 04: Tìm kiếm sản phẩm nâng cao
* **Mô tả:** Cho phép khách hàng tìm kiếm bằng ngôn ngữ tự nhiên thay vì chỉ gõ từ khóa.
* **Kịch bản:** Khách hỏi: "Tìm cho tôi laptop [loại] dòng [dòng sản phẩm] của [nhà sản xuất]". (Ví dụ: "Tìm laptop gaming dòng ROG của Asus").
* **Yêu cầu:** Bot phải phân tích và bóc tách các thực thể để lọc sản phẩm từ CSDL (`category=laptop`, `manufacturer=asus`, `tag=gaming,rog`).

#### 05: So sánh sản phẩm
* **Mô tả:** Cho phép khách hàng so sánh 2 hoặc nhiều sản phẩm.
* **Kịch bản:** Khách hỏi: "So sánh iPhone 16 Pro và Samsung S25 Ultra".
* **Yêu cầu:**
    1.  Hệ thống truy vấn CSDL để lấy thông số kỹ thuật của 2 sản phẩm.
    2.  Gửi *cả 2 bộ thông số* này cho AI.
    3.  AI trả về 2 phần: (1) Bảng so sánh khách quan (từ CSDL), và (2) Một đoạn "đánh giá" (ví dụ: "iPhone 16 mạnh hơn về hiệu năng, nhưng Samsung S25 có camera zoom tốt hơn...").

#### 06: Gợi ý sản phẩm
* **Mô tả:** Chủ động hoặc bị động gợi ý sản phẩm
* **Kịch bản:** 
    * Khi khách hỏi về "iPhone 16", bot gợi ý: "Bạn có muốn mua thêm Ốp lưng hoặc Sạc nhanh không?".
    * Khi khách hỏi về "iPhone 16 128GB", bot gợi ý: "Bản 256GB đang có ưu đãi tốt hơn...".

#### 07: Tích hợp Giỏ hàng & Thanh toán
* **Mô tả:** Cho phép khách hàng thao tác với giỏ hàng ngay trong khi chat.
* **Yêu cầu:** Bot phải có khả năng xử lý các lệnh:
    * **Thêm vào giỏ:** "Thêm iPhone 16 256GB màu Đen vào giỏ hàng" (Bot gọi API `cart->add()`).
    * **Thanh toán:** Bot cung cấp đường link trực tiếp đến trang `checkout`.

#### 08: Giao tiếp Đa ngôn ngữ
* **Mô tả:** Bot tự động nhận diện ngôn ngữ của khách hàng (ví dụ: Tiếng Anh, Tiếng Việt) và trả lời bằng ngôn ngữ đó.
* **Yêu cầu:** Chức năng này yêu cầu CSDL OpenCart phải được cấu hình đa ngôn ngữ

---

### B. Chức năng cho Quản trị viên (Admin)

Đây là các chức năng cấu hình và giám sát trong Backend OpenCart. 

#### 01: Cài đặt và Quản lý chung
* **Cài/Gỡ Module:** Cài đặt và gỡ bỏ module chatbot dễ dàng qua `Extensions > Installer` (file `.ocmod.zip`).
* **Bật/Tắt Module:** Bật/tắt nhanh module trong `Extensions > Modules`. 
* **Phân quyền:** Chức năng cấu hình module phải được bảo vệ.  Chỉ nhóm Admin có quyền `Access/Modify` mới được phép truy cập. 

#### 02: Cấu hình Nhà cung cấp AI (Kết nối Bot)
* **Chọn Provider:** Cho phép chọn 1 trong 5 nhà cung cấp: OpenAI, Claude, Gemini, Cloudflare, Ollama.
* **Nhập Thông tin Kết nối:** Cung cấp các ô nhập liệu tương ứng:
    * `API Key` (cho 4 nhà cung cấp đám mây).
    * `Account ID` (bắt buộc cho Cloudflare).
    * `Server URL` (bắt buộc cho Ollama, ví dụ: `http://localhost:11434`).
* **Chọn Model:** Cho phép Admin nhập tên model AI muốn dùng (ví dụ: `gpt-4o`, `llama3`).
* **Viết Lời dặn (System Prompt):** Cung cấp một hộp thoại lớn để "dạy" bot về vai trò, giọng điệu, và các quy tắc

#### 03: Kiểm tra và Tùy chỉnh (Giao diện & Vận hành)
* **Test API:** Cung cấp một nút "Kiểm tra kết nối" (Test API) để gửi yêu cầu thử đến provider đã chọn. Phải hiển thị kết quả rõ ràng (ví dụ: "Kết nối thành công!" hoặc "Lỗi 401: Sai API Key").
* **Lưu & Xác thực:** Khi bấm "Lưu", hệ thống phải kiểm tra (validate) các trường bắt buộc (ví dụ: chọn Cloudflare thì phải nhập Account ID).
* **Gắn vào Layout:** Tích hợp với `Design > Layouts` của OpenCart, cho phép Admin chọn trang để widget chat xuất hiện (Trang chủ, Trang sản phẩm, v.v...).
* **Tùy chọn Giao diện:** Cho phép tùy chỉnh cơ bản (chọn màu chủ đạo, thay đổi icon widget).

#### 04: Thống kê & Phân tích
* **Mô tả:** Cung cấp một Bảng điều khiển (Dashboard) thống kê các tương tác của khách hàng với chatbot.
* **Yêu cầu:** Hệ thống phải ghi lại (log) các sự kiện và hiển thị:
    * Biểu đồ "Top 10 sản phẩm được hỏi nhiều nhất".
    * Biểu đồ "Top 10 sản phẩm được mua nhiều nhất (qua chatbot)".
    * Thống kê "Các loại/dòng sản phẩm được tìm kiếm nhiều nhất".

#### 05: Lịch sử Hội thoại
* **Mô tả:** Admin phải có khả năng xem lại toàn bộ lịch sử chat của từng khách hàng (ẩn danh hoặc đã đăng nhập).
* **Yêu cầu:**
    * Tất cả tin nhắn (khách và bot) phải được lưu vào CSDL
    * Trang Admin phải có giao diện để tìm kiếm, lọc và đọc lại các đoạn chat.
* **Mục đích:** Hỗ trợ gỡ lỗi (debug) khi bot trả lời sai, và giám sát chất lượng dịch vụ.