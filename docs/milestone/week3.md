## Tuần 3 — Hoàn thiện tính năng nâng cao & Tối ưu trải nghiệm người dùng

Thời hạn: (10/11/2025 - 14/11/2025)

### Mục tiêu tuần

- Hoàn thiện cơ chế chuyển đổi linh hoạt giữa chatbot AI và tư vấn viên.
- Nâng cao khả năng tư vấn sản phẩm của chatbot (công dụng, đặc điểm).
- Cải thiện giao diện chat với tính năng tùy chỉnh kích thước.
- Xây dựng tính năng hiển thị thông tin tư vấn viên cho người dùng.
- Phát triển chức năng kết thúc đối thoại với quản lý trạng thái conversation.

### Danh sách công việc (Tuần 3)

1. Thiết kế phần chuyển đổi giữa chatbot và tư vấn viên
	 - Kết quả đạt được: nút "Live Agent" cho người dùng, giao diện admin hiển thị conversation từ AI, cơ chế chuyển đổi mode.

2. Chatbot trả lời về công dụng, đặc điểm sản phẩm
	 - Kết quả đạt được: AI có thể phân tích và trả lời chi tiết về đặc điểm, công dụng sản phẩm từ database.

3. Tùy chỉnh kích thước khung chat
	 - Kết quả đạt được: người dùng có thể resize chat window theo chiều cao, lưu preference vào localStorage.

4. Hiển thị tên tư vấn viên 
	 - Kết quả đạt được: chat interface hiển thị tên advisor khi đang trong advisor mode, phân biệt rõ AI vs Human.

5. Tính năng kết thúc đối thoại 
	 - Kết quả đạt được: nút "End Conversation", cập nhật trạng thái database, vô hiệu hóa gửi tin nhắn sau khi kết thúc, UI đồng bộ giữa user và advisor.

### Chi tiết công việc đã hoàn thành

#### 1) Thiết kế phần chuyển đổi giữa chatbot và tư vấn viên
**Mô tả**: Xây dựng cơ chế cho phép người dùng chuyển từ chat với AI sang chat với tư vấn viên thực tế khi cần hỗ trợ chuyên sâu hơn.

**Công việc đã thực hiện**:
- Thêm nút "Live Agent" trong chat interface người dùng
- Tạo API endpoint `requestAgent()` để chuyển đổi mode
- Cập nhật bảng `oc_itxchatbot_messages` với cột `channel` để phân biệt AI và agent
- Xây dựng giao diện admin panel để advisor nhận và trả lời conversation
- Implement real-time polling (5s interval) để đồng bộ messages giữa user và advisor
- Thêm visual indicator trong chat để người dùng biết đang chat với AI hay Human

**Kiến trúc thực tế**:
```
User Interface (catalog/view/javascript/itxchatbot.js)
  ↓ requestAgent()
Controller (catalog/controller/module/itxchatbot.php)
  ↓ updateChannel('agent')
Model (catalog/model/extension/itxchatbot/chat.php)
  ↓ UPDATE messages SET channel='agent'
Admin Panel (admin/view/javascript/itxchatbot.js)
  ↓ polling syncMessages()
  ↓ sendAgentReply()
Controller (admin/controller/module/itxchatbot.php)
```

**Files modified**:
- `catalog/controller/module/itxchatbot.php`: thêm `requestAgent()`, `updateChannel()`
- `catalog/model/extension/itxchatbot/chat.php`: thêm `updateChannel()`, `getAgentConversations()`
- `admin/controller/module/itxchatbot.php`: thêm `sendAgentReply()`, `getConversations()`
- `admin/model/extension/itxchatbot/chat.php`: thêm `getConversationSummaries()`, `getConversationMessages()`
- `catalog/view/javascript/itxchatbot.js`: thêm nút Live Agent, visual indicator
- `admin/view/javascript/itxchatbot.js`: xây dựng conversation list, message sync, reply form

**Kết quả**:
- ✅ Người dùng có thể nhấn "Live Agent" để chuyển sang tư vấn viên
- ✅ Tư vấn viên nhìn thấy danh sách conversations và toàn bộ lịch sử chat
- ✅ Messages được đồng bộ real-time giữa user và advisor
- ✅ Có phân biệt rõ ràng khi đang chat với AI vs Advisor

---

#### 2) Chatbot trả lời về công dụng, đặc điểm sản phẩm
**Mô tả**: Nâng cao khả năng tư vấn của chatbot bằng cách tích hợp AI để phân tích và trả lời chi tiết về đặc điểm, công dụng, ưu nhược điểm của sản phẩm.

**Công việc đã thực hiện**:
- Tích hợp AI client (OpenAI/Claude) để xử lý natural language queries
- Xây dựng `database_context.php` để trích xuất thông tin sản phẩm từ database OpenCart
- Implement context building với product details (name, description, attributes, category, price, stock)
- Tạo prompts chuyên biệt để AI phân tích và tư vấn sản phẩm
- Xử lý các intent liên quan đến đặc điểm sản phẩm: "product_features", "product_benefits", "product_comparison"

**Kiến trúc thực tế**:
```
User Query: "Cho tôi biết đặc điểm của iPhone 15"
  ↓
Intent Detection (system/library/itxchatbot/helpers/intent_helpers.php)
  ↓ identify intent="product_features"
Database Context (system/library/itxchatbot/database_context.php)
  ↓ getProductDetails(product_id)
  ↓ getProductAttributes(), getProductDescription()
AI Client (system/library/itxchatbot/ai_client.php)
  ↓ buildPrompt(context + user_query)
  ↓ call OpenAI/Claude API
Response Processing
  ↓ format and return to user
```

**Files created/modified**:
- `system/library/itxchatbot/ai_client.php`: client để gọi AI API
- `system/library/itxchatbot/database_context.php`: extract product info từ database
- `system/library/itxchatbot/helpers/intent_helpers.php`: phân loại intent
- `system/library/itxchatbot/helpers/context_helpers.php`: build context cho AI
- `catalog/controller/module/itxchatbot.php`: integrate AI response vào chat flow

**Prompts sử dụng**:
```
System: "Bạn là trợ lý bán hàng chuyên nghiệp. Dựa trên thông tin sản phẩm sau, 
hãy tư vấn chi tiết cho khách hàng:
- Tên: {product_name}
- Mô tả: {description}
- Đặc điểm: {attributes}
- Giá: {price}
- Danh mục: {category}

Hãy trả lời ngắn gọn, dễ hiểu, tập trung vào lợi ích cho khách hàng."
```

**Kết quả**:
- ✅ Chatbot có thể trả lời câu hỏi về đặc điểm sản phẩm: "Sản phẩm này có những tính năng gì?"
- ✅ Tư vấn công dụng: "Sản phẩm này dùng để làm gì? Phù hợp với ai?"
- ✅ So sánh sản phẩm: "So sánh iPhone 15 và Samsung S24"
- ✅ Giải thích ưu nhược điểm dựa trên specifications và reviews

---

#### 3) Tùy chỉnh kích thước khung chat
**Mô tả**: Cho phép người dùng thay đổi kích thước (chiều cao) của cửa sổ chat theo sở thích cá nhân để tối ưu trải nghiệm.

**Công việc đã thực hiện**:
- Implement draggable resize handle ở top edge của chat window
- Thêm CSS cho resize handle với visual feedback (hover, active states)
- Sử dụng localStorage để lưu preference kích thước của người dùng
- Set giới hạn min/max height (300px - 80vh) để đảm bảo usability
- Smooth animation khi resize


**Kết quả**:
- ✅ Người dùng có thể kéo top edge của chat window để thay đổi chiều cao
- ✅ Kích thước được lưu vào localStorage và persist qua các lần truy cập
- ✅ Visual feedback rõ ràng khi hover/drag
- ✅ Giới hạn min/max height hợp lý

---

#### 4) Hiển thị tên tư vấn viên
**Mô tả**: Khi người dùng chuyển sang chat với tư vấn viên, hiển thị tên của advisor để tạo trải nghiệm cá nhân hóa và xây dựng trust.

**Công việc đã thực hiện**:
- Lấy thông tin advisor (firstname, lastname) từ bảng `oc_user` khi gửi message
- Trả về advisor info trong API response cùng với message content
- Hiển thị tên advisor trong chat bubble hoặc header
- Phân biệt visual giữa AI messages và Advisor messages
- Thêm avatar/icon khác nhau cho AI vs Human advisor

**Kết quả**:
- ✅ Tên tư vấn viên hiển thị rõ ràng trong mỗi tin nhắn từ advisor
- ✅ Visual distinction giữa AI (robot icon) và Human advisor (person icon)
- ✅ Tạo cảm giác cá nhân hóa và trust cho người dùng
- ✅ Advisor name được lấy từ user account trong admin

---

#### 5) Tính năng kết thúc đối thoại
**Mô tả**: Cho phép người dùng hoặc tư vấn viên kết thúc cuộc hội thoại, cập nhật trạng thái và ngăn gửi tin nhắn mới sau khi conversation đã ended.

**Công việc đã thực hiện**:
- Thêm cột `conversation_status` ENUM('active', 'ended') vào bảng `oc_itxchatbot_messages`
- Tạo migration script `migrate_add_status.php` để tự động update schema
- Xây dựng nút "End Conversation" trong user chat interface
- Implement API `endConversation()` để cập nhật trạng thái
- Thêm validation trong controller để ngăn gửi message khi conversation đã ended
- Đồng bộ UI: hide "Live Agent" button sau khi end, disable form trong admin panel
- Sử dụng sessionStorage để persist trạng thái "ended" qua page reload
- Admin console hiển thị badge "Ended" và disable send button
- Polling mechanism check status mỗi 5 giây để real-time update


**Kết quả**:
- ✅ Người dùng có thể click "End Conversation" để kết thúc chat
- ✅ Sau khi end, agent không thể gửi tin nhắn (backend validation)
- ✅ Nút "Live Agent" bị ẩn và không reappear sau reload (sessionStorage)
- ✅ Admin console hiển thị badge "Ended" và disable send form
- ✅ Status được đồng bộ real-time qua polling mechanism
- ✅ Database consistency: TẤT CẢ messages trong ended conversation có status='ended'
- ✅ Migration script chạy tự động, không cần manual SQL execution

---

### Tiêu chí nghiệm thu tuần 3

- ✅ **Chuyển đổi AI ↔ Advisor hoạt động trơn tru**: User click Live Agent → admin nhận conversation → messages sync real-time → phân biệt rõ AI vs Human.

- ✅ **Chatbot tư vấn sản phẩm thông minh**: Trả lời được câu hỏi về đặc điểm, công dụng, ưu nhược điểm của sản phẩm dựa trên database context và AI analysis.

- ✅ **Chat window có thể resize**: User kéo top edge để thay đổi chiều cao, preference được lưu vào localStorage, có giới hạn min/max hợp lý.

- ✅ **Hiển thị tên advisor**: Mỗi message từ human advisor hiển thị tên (firstname + lastname), có icon phân biệt với AI, tạo trust và personalization.

- ✅ **End Conversation hoạt động hoàn hảo**: 
  - User/advisor có thể end conversation
  - Sau khi end, không thể gửi message (backend validation)
  - UI cập nhật đúng: hide button (user), disable form (admin)
  - Status persist qua page reload
  - Database consistent: tất cả messages trong ended conversation có status='ended'
  - Real-time sync giữa user và admin

- ✅ **Code quality**: Có migration script, error handling, debug tools, documentation đầy đủ.

- ✅ **Testing**: Đã test toàn bộ flow, không có critical bugs, edge cases được handle.

---

**Ghi chú**: Tuần 3 đã hoàn thành tốt các mục tiêu đề ra. Các tính năng core đã stable và ready for production. Documentation và debug tools đầy đủ giúp maintain và troubleshoot dễ dàng trong tương lai.
