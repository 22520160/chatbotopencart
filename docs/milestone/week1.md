## Tuần 1 — Tiến độ & Kế hoạch thiết kế Chatbot

Thời hạn: (27/10/2025 - 31/10/2025)

### Mục tiêu tuần

- Nghiên cứu các giải pháp chatbot phù hợp cho website bán hàng.
- Thiết kế chức năng tìm thông tin sản phẩm dựa trên cơ sở dữ liệu hiện có.
- Xây dựng tiêu chí so sánh và đánh giá sản phẩm để hiển thị cho người dùng.
- Nghiên cứu luồng chuyển đổi giữa Chatbot (AI) và tư vấn viên (người).

### Danh sách công việc (Tuần 1)

1. Nghiên cứu chatbots cho website bán hàng — trạng thái: in-progress
	 - Kết quả mong đợi: báo cáo ngắn (1 trang) gồm các nền tảng, ưu/nhược, cách tích hợp với OpenCart.
2. Thiết kế chức năng tìm thông tin sản phẩm — trạng thái: not-started
	 - Kết quả mong đợi: sơ đồ luồng, mapping query → SQL/API, ví dụ truy vấn, định dạng JSON trả về.
3. So sánh và đánh giá sản phẩm — trạng thái: not-started
	 - Kết quả mong đợi: tiêu chí so sánh và mẫu hiển thị so sánh.
4. Nghiên cứu chức năng chuyển đổi AI ↔ tư vấn viên — trạng thái: not-started
	 - Kết quả mong đợi: triggers, metadata cần lưu, sequence hand-off (notification, mở ticket, gắn tag).
5. Soạn `week1.md` — trạng thái: not-started
6. Review & chốt kết quả tuần 1 — trạng thái: not-started

### Chi tiết công việc & hướng thực hiện

#### 1) Nghiên cứu chatbots cho website bán hàng
- Việc cần làm: tổng hợp 4–6 nền tảng/giải pháp (ví dụ: ChatGPT API, Rasa, Botpress, Dialogflow, một số extension OpenCart nếu có).
- Tiêu chí đánh giá: chi phí, dễ tích hợp, hỗ trợ truy vấn DB, contextual memory, hỗ trợ chuyển tiếp cho agent, latency, bảo mật (rate limit, auth).
- Deliverable: bảng tóm tắt (tên, mô tả ngắn, tích hợp với OpenCart: dễ/khó, note về privacy/GDPR nếu cần).

#### 2) Thiết kế chức năng tìm thông tin sản phẩm
- Yêu cầu cơ bản:
	- Hỗ trợ truy vấn theo tên/mã/thuộc tính (color, size), lọc theo danh mục/giá, tìm theo mô tả ngắn.
	- Trả về tối đa N kết quả có xếp hạng (matching score) và đường dẫn tới trang sản phẩm.
- Kiến trúc đề xuất:
	- Intent detection (đơn giản): xác định intent = "search_product" nếu chứa từ khóa liên quan.
	- Query mapping → build SQL/ORM: SELECT id, name, price, stock, rating, description FROM product WHERE name LIKE '%...%' OR model = '...'
	- Pagination và limit.
- Đầu ra (JSON mẫu):
	{
		"results_count": 2,
		"products": [
			{"id": 123, "name": "Sản phẩm A", "price": 250000, "stock": 10, "rating": 4.5, "link": "/product/123"},
			...
		]
	}
- Các trường cần mapping từ DB: product_id, name, model/code, price, special_price, quantity/stock_status, rating, image, category_id, url.

#### 3) So sánh và đánh giá sản phẩm
- Tiêu chí gợi ý: giá, rating, khuyến mãi, trạng thái kho, thời gian giao hàng, bảo hành.
- Hiển thị: tóm tắt 3 sản phẩm đầu theo bảng ngắn trong chat (text + link + badge "Giá tốt nhất" / "Khuyến mãi").
- Nếu người dùng yêu cầu so sánh chi tiết, trả về bảng với các hàng: tên, giá, rating, kho, promtion.

#### 4) Chuyển đổi giữa Chatbot và tư vấn viên (AI ↔ human)
- Nghiên cứu, tìm hiểu nhiều nền tảng, các nguồn tài liệu khác nhau về cách thiết kế.

### Nhật ký tiến độ (cập nhật)

### Rủi ro & Giải pháp ứng phó
- Rủi ro: Kết quả tìm sản phẩm không chính xác do mapping trường không đầy đủ → Kiểm tra sample queries và refine mapping.
- Rủi ro: Chuyển tiếp agent chậm → định nghĩa SLA/timeout, fallback message.
- Rủi ro: Lộ thông tin người dùng → kiểm tra privacy, chỉ chuyển metadata cần thiết.

### Tiêu chí nghiệm thu tuần 1
- Có báo cáo ngắn về nền tảng chatbot phù hợp.
- Có thiết kế sơ bộ cho API/SQL tìm sản phẩm, mẫu JSON trả về.
- Có bộ tiêu chí so sánh sản phẩm và mẫu hiển thị chat.

---

Ghi chú: cập nhật file này liên tục trong tuần khi có kết quả cụ thể (bảng so sánh, ví dụ SQL, mockup trả lời chat).
