## Tuần 2 — Phát triển tính năng Advisor & Tương tác nâng cao

Thời hạn: (03/11/2025 - 07/11/2025)

### Mục tiêu tuần

- Xây dựng role Advisor (tư vấn viên) trong trang quản trị.
- Thiết kế hệ thống tư vấn viên trực tiếp hoạt động song song với chatbot AI.
- Phát triển tính năng chatbot thêm sản phẩm vào giỏ hàng.
- Tích hợp khả năng gửi ảnh cho người dùng trong chat.
- Xây dựng hệ thống hiển thị thông tin người dùng và lịch sử chat cho tư vấn viên.

### Danh sách công việc (Tuần 2)

1. Tạo role Advisor trong trang quản trị — trạng thái: not-started
	 - Kết quả mong đợi: role mới trong hệ thống phân quyền, giao diện quản lý danh sách advisor.
2. Thiết kế hệ thống tư vấn viên song song với chatbot — trạng thái: not-started
	 - Kết quả mong đợi: sơ đồ kiến trúc, API endpoints, cơ chế chuyển đổi AI ↔ human.
3. Tính năng thêm vào giỏ hàng qua chatbot — trạng thái: not-started
	 - Kết quả mong đợi: API endpoint, xử lý intent, flow thêm sản phẩm, xác nhận với người dùng.
4. Tính năng gửi ảnh cho người dùng — trạng thái: not-started
	 - Kết quả mong đợi: upload/storage mechanism, render ảnh trong chat interface.
5. Hiển thị thông tin người dùng & lịch sử chat cho advisor — trạng thái: not-started
	 - Kết quả mong đợi: giao diện advisor panel, API lấy thông tin user và conversation history.
6. Soạn `week2.md` — trạng thái: completed
7. Review & chốt kết quả tuần 2 — trạng thái: not-started

### Chi tiết công việc & hướng thực hiện

#### 1) Tạo role Advisor trong trang quản trị
- Việc cần làm:
	- Thêm user group mới "Advisor" trong bảng `oc_user_group` với các quyền phù hợp.
	- Tạo permissions cho: xem danh sách chat, trả lời chat, xem thông tin khách hàng, chuyển chat về AI.
	- Xây dựng giao diện quản lý: thêm/xóa/sửa advisor, gán quyền.
- Kiến trúc đề xuất:
	- Controller: `admin/controller/user/advisor.php`
	- Model: `admin/model/user/advisor.php`
	- View: `admin/view/template/user/advisor.twig`
	- Bảng DB: sử dụng `oc_user` với `user_group_id` tương ứng với advisor role.
- Các quyền cần thiết:
	- `module/itxchatbot/view_conversations`
	- `module/itxchatbot/reply_messages`
	- `module/itxchatbot/view_customer_info`
	- `module/itxchatbot/transfer_to_ai`

#### 2) Thiết kế hệ thống tư vấn viên song song với chatbot
- Yêu cầu cơ bản:
	- Hỗ trợ chuyển đổi linh hoạt giữa AI và human advisor.
	- Queue management: phân phối cuộc hội thoại cho advisor có sẵn.
	- Real-time notification cho advisor khi có yêu cầu mới.
	- Tracking trạng thái cuộc hội thoại: AI_MODE, WAITING_ADVISOR, ADVISOR_MODE, RESOLVED.
- Kiến trúc đề xuất:
	- WebSocket/Long polling cho real-time messaging.
	- Bảng `oc_chatbot_conversation`:
		```sql
		CREATE TABLE oc_chatbot_conversation (
			conversation_id INT PRIMARY KEY AUTO_INCREMENT,
			customer_id INT,
			session_id VARCHAR(255),
			mode ENUM('ai', 'waiting', 'advisor', 'resolved') DEFAULT 'ai',
			advisor_id INT NULL,
			created_at DATETIME,
			updated_at DATETIME,
			transferred_at DATETIME NULL
		);
		```
	- Bảng `oc_chatbot_message`:
		```sql
		CREATE TABLE oc_chatbot_message (
			message_id INT PRIMARY KEY AUTO_INCREMENT,
			conversation_id INT,
			sender_type ENUM('customer', 'ai', 'advisor'),
			sender_id INT NULL,
			message TEXT,
			message_type ENUM('text', 'image', 'product', 'cart_action') DEFAULT 'text',
			metadata JSON,
			created_at DATETIME
		);
		```
- API endpoints:
	- `POST /api/chatbot/transfer-to-advisor`: chuyển chat sang advisor
	- `POST /api/chatbot/transfer-to-ai`: chuyển chat về AI
	- `GET /api/chatbot/advisor/pending`: lấy danh sách chat đang chờ
	- `POST /api/chatbot/advisor/accept`: advisor nhận chat
	- `POST /api/chatbot/advisor/send-message`: advisor gửi tin nhắn

#### 3) Tính năng thêm vào giỏ hàng qua chatbot
- Yêu cầu cơ bản:
	- Chatbot nhận diện intent "add_to_cart" từ câu hỏi người dùng.
	- Xác định sản phẩm và số lượng cần thêm.
	- Xác nhận với người dùng trước khi thêm vào giỏ.
	- Gọi API OpenCart để thêm sản phẩm vào session cart.
- Flow xử lý:
	1. User: "Thêm sản phẩm iPhone 15 vào giỏ hàng"
	2. Bot: phân tích intent → tìm product_id
	3. Bot: "Bạn muốn thêm iPhone 15 (Giá: 20.000.000đ) với số lượng bao nhiêu?"
	4. User: "2 cái"
	5. Bot: gọi API → thêm vào cart
	6. Bot: "Đã thêm 2 iPhone 15 vào giỏ hàng. Xem giỏ hàng tại [đây](/checkout/cart)"
- API cần tích hợp:
	- OpenCart Cart API: `$this->cart->add($product_id, $quantity, $option)`
	- Endpoint: `POST /api/chatbot/cart/add`
	- Request body:
		```json
		{
			"product_id": 123,
			"quantity": 2,
			"options": {}
		}
		```
	- Response:
		```json
		{
			"success": true,
			"message": "Đã thêm sản phẩm vào giỏ hàng",
			"cart_total": 40000000,
			"cart_count": 2
		}
		```

#### 4) Tính năng gửi ảnh cho người dùng
- Yêu cầu cơ bản:
	- Chatbot hoặc advisor có thể gửi ảnh sản phẩm, ảnh hướng dẫn cho người dùng.
	- Hỗ trợ upload ảnh từ advisor panel.
	- Render ảnh trong chat interface với lightbox.
- Kiến trúc đề xuất:
	- Upload endpoint: `POST /api/chatbot/upload-image`
	- Storage: lưu trong `image/chatbot/` với tên file unique (hash).
	- Validation: kiểm tra type (jpg, png, gif), size (max 5MB).
	- Message format:
		```json
		{
			"message_type": "image",
			"content": "Đây là hình ảnh sản phẩm",
			"image_url": "/image/chatbot/abc123.jpg",
			"thumbnail_url": "/image/chatbot/abc123_thumb.jpg"
		}
		```
- Frontend rendering:
	- Hiển thị thumbnail trong chat bubble.
	- Click để mở lightbox/full size.
	- Lazy loading cho performance.

#### 5) Hiển thị thông tin người dùng & lịch sử chat cho advisor
- Yêu cầu cơ bản:
	- Advisor panel hiển thị tên người dùng (nếu đã đăng nhập) hoặc "Guest" + session_id.
	- Hiển thị toàn bộ lịch sử chat từ đầu cuộc hội thoại (bao gồm cả phần chat với AI).
	- Thông tin khách hàng: email, phone, địa chỉ, lịch sử đơn hàng (nếu có).
- Kiến trúc đề xuất:
	- Advisor Panel Layout:
		```
		+-----------------------------------+
		| Conversations List | Chat Window  |
		|                    | - Customer   |
		|                    |   Info       |
		|                    | - Chat       |
		|                    |   History    |
		|                    | - Reply Box  |
		+-----------------------------------+
		```
	- API endpoints:
		- `GET /api/chatbot/advisor/conversation/{id}`: lấy toàn bộ messages
		- `GET /api/chatbot/advisor/customer/{id}`: lấy thông tin khách hàng
	- Customer info display:
		```json
		{
			"customer_id": 456,
			"name": "Nguyễn Văn A",
			"email": "nguyenvana@example.com",
			"phone": "0901234567",
			"is_logged_in": true,
			"total_orders": 5,
			"total_spent": 15000000,
			"last_order_date": "2025-10-15"
		}
		```
	- Chat history format:
		- Hiển thị avatar/icon khác nhau cho customer, AI, advisor.
		- Timestamp cho mỗi tin nhắn.
		- Đánh dấu điểm chuyển đổi: "Cuộc hội thoại được chuyển từ AI sang tư vấn viên lúc 14:30"

### Nhật ký tiến độ (cập nhật)

- **07/11/2025**: Tạo file `week2.md` với kế hoạch chi tiết các tính năng.

### Rủi ro & Giải pháp ứng phó

- **Rủi ro**: Real-time messaging có thể gặp vấn đề về performance khi số lượng conversation tăng → Giải pháp: sử dụng Redis cho queue management, implement pagination cho chat history.
- **Rủi ro**: Phân quyền advisor không đầy đủ, có thể truy cập thông tin nhạy cảm → Giải pháp: kiểm tra kỹ permissions, chỉ expose thông tin cần thiết, audit log cho mọi action.
- **Rủi ro**: Upload ảnh có thể bị lỗi hoặc upload file độc hại → Giải pháp: validate strict (mime type, extension, size), scan malware, sử dụng thư mục isolated.
- **Rủi ro**: Chatbot thêm sai sản phẩm vào giỏ hàng → Giải pháp: luôn yêu cầu xác nhận từ người dùng trước khi thực hiện action, log mọi cart action.
- **Rủi ro**: Advisor không nhận được notification real-time → Giải pháp: implement fallback mechanism (email notification), heartbeat checking.

### Tiêu chí nghiệm thu tuần 2

- ✅ Có role Advisor trong admin panel với đầy đủ permissions.
- ✅ Có giao diện advisor panel hoạt động, hiển thị danh sách conversation và chi tiết chat.
- ✅ Chức năng chuyển đổi AI ↔ Advisor hoạt động ổn định.
- ✅ Chatbot có thể thêm sản phẩm vào giỏ hàng với xác nhận từ người dùng.
- ✅ Có thể gửi và hiển thị ảnh trong chat interface.
- ✅ Advisor thấy được tên người dùng (hoặc Guest) và toàn bộ lịch sử chat từ đầu.
- ✅ Code được test cơ bản, không có lỗi critical.

---

**Ghi chú**: Cập nhật file này liên tục trong tuần khi hoàn thành từng task. Ghi rõ các vấn đề gặp phải và cách giải quyết để tham khảo cho các tuần sau.
