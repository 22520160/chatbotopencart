# Hướng dẫn thiết lập Role Tư vấn viên (Advisor)

## Mục đích
Tạo nhóm người dùng (User Group) chuyên biệt cho các tư vấn viên, chỉ có quyền truy cập vào phần Live Agent Console để trả lời tin nhắn khách hàng, không có quyền truy cập vào các chức năng quản trị khác.

---

## Các bước thiết lập

### Bước 1: Tạo User Group mới

1. Đăng nhập vào **Admin Panel** của OpenCart
2. Vào menu: **System → Users → User Groups**
3. Click nút **Add New** (dấu +) ở góc trên bên phải
4. Điền thông tin:
   - **User Group Name**: `Advisor` hoặc `Tư vấn viên`

### Bước 2: Cấu hình quyền Access Permission

Trong tab **Edit User Groups**, tìm và chọn các mục sau:

#### 1. Trong phần Permissions:
- ✅ `marketplace/extension` - Để truy cập danh sách extensions
- ✅ `extension/module` - Để truy cập các module extensions

#### 3. Trong phần Extensions
- ✅ `extension/itxchatbot/module/itxchatbot` - Truy cập Live Agent Console


### Bước 4: Lưu cấu hình

1. Click nút **Save** (biểu tượng đĩa) ở góc trên bên phải
2. Kiểm tra thông báo "Success: You have modified user groups!"

---

## Tạo tài khoản Tư vấn viên

### Bước 1: Thêm User mới

1. Vào menu: **System → Users → Users**
2. Click nút **Add New** (dấu +)
3. Điền thông tin:
   - **Username**: Tên đăng nhập (ví dụ: `advisor1`, `tuvanvien1`)
   - **User Group**: Chọn `Advisor` (vừa tạo ở trên)
   - **Firstname**: Tên (ví dụ: `Nguyễn`)
   - **Lastname**: Họ (ví dụ: `Văn A`)
   - **Email**: Email của tư vấn viên
   - **Password**: Mật khẩu
   - **Confirm Password**: Nhập lại mật khẩu
   - **Status**: `Enabled`

### Bước 2: Lưu User

1. Click nút **Save**
2. Kiểm tra thông báo thành công

---

## Kiểm tra quyền truy cập

### Test đăng nhập với tài khoản Advisor:

1. **Đăng xuất** khỏi tài khoản admin hiện tại
2. **Đăng nhập** bằng tài khoản advisor vừa tạo
3. Kiểm tra:
   - ✅ Có thể truy cập **Dashboard**
   - ✅ Có thể vào **Extensions → Extensions → Modules**
   - ✅ Có thể thấy và click **Edit** ở module **AI Chatbot - Intelligent Assistant**
   - ✅ Có thể truy cập tab **Live Agent Console**
   - ✅ Có thể xem danh sách conversations
   - ✅ Có thể gửi tin nhắn reply khách hàng
   - ❌ **KHÔNG** thấy các menu khác như Catalog, Sales, Customers, Marketing, Design, System (trừ Users)

---

## Tóm tắt quyền của Advisor

| Chức năng | Quyền |
|-----------|-------|
| Đăng nhập/Đăng xuất | ✅ Có |
| Xem Dashboard | ✅ Có |
| Truy cập Live Agent Console | ✅ Có |
| Xem danh sách hội thoại | ✅ Có |
| Gửi tin nhắn cho khách hàng | ✅ Có |
| Gửi ảnh cho khách hàng | ✅ Có |
---

## Lưu ý quan trọng

1. **Tên hiển thị**: Tên tư vấn viên hiển thị cho khách hàng sẽ là **Firstname + Lastname** (ví dụ: "Nguyễn Văn A"), không phải username

2. **Mở rộng quyền** (nếu cần):
   - Nếu muốn advisor xem thông tin khách hàng: thêm `customer/customer` vào Access Permission
   - Nếu muốn advisor xem đơn hàng: thêm `sale/order` vào Access Permission

3. **Nhiều tư vấn viên**:
   - Có thể tạo nhiều tài khoản advisor
   - Tất cả đều sử dụng cùng User Group "Advisor"
   - Mỗi tin nhắn sẽ hiển thị tên của advisor đã gửi

---

## Xử lý sự cố

### Vấn đề: Advisor không thấy Live Agent Console tab

**Nguyên nhân**: Thiếu quyền truy cập

**Giải pháp**:
1. Đăng nhập bằng tài khoản admin chính
2. Vào **System → Users → User Groups**
3. Edit nhóm **Advisor**
4. Kiểm tra lại Access Permission và Modify Permission có chứa:
   - `extension/itxchatbot/module/itxchatbot`

### Vấn đề: Advisor không gửi được tin nhắn

**Nguyên nhân**: Thiếu quyền Modify

**Giải pháp**:
1. Vào **System → Users → User Groups**
2. Edit nhóm **Advisor**
3. Trong tab **Modify Permission**, đảm bảo có tích:
   - `extension/itxchatbot/module/itxchatbot`

### Vấn đề: Tên hiển thị là username thay vì tên đầy đủ

**Nguyên nhân**: Chưa cập nhật code mới nhất

**Giải pháp**:
1. Đảm bảo đã cập nhật extension lên phiên bản mới nhất
2. Clear cache: Dashboard → Developer Settings → Refresh (Theme và SASS)
3. Clear browser cache: Ctrl + F5

---

## Kết luận

Sau khi hoàn tất các bước trên, bạn đã có một hệ thống phân quyền hoàn chỉnh cho các tư vấn viên, cho phép họ:
- ✅ Truy cập Live Agent Console một cách an toàn
- ✅ Trả lời tin nhắn khách hàng hiệu quả
- ✅ Không can thiệp vào các chức năng quản trị quan trọng của hệ thống

Điều này giúp tăng cường bảo mật và quản lý nhân sự hiệu quả hơn.