HAPA MART - BẢN TÍCH HỢP PHP + MYSQL CHO XAMPP

1. CÀI ĐẶT
- Bật Apache và MySQL trong XAMPP.
- Tạo thư mục: C:\xampp\htdocs\HAPA_MART
- Giải nén/copy 4 file: index.html, api.php, config.php, hapa_mart_new_fixed.sql vào thư mục trên.
- Mở http://localhost/phpmyadmin
- Chọn Import, chọn hapa_mart_new_fixed.sql và chạy.
  LƯU Ý: Nên import vào database hapa_mart mới/rỗng. Nếu đã có bảng orders cũ,
  hãy sao lưu trước; schema mới bổ sung customer_email để tra cứu đơn theo tài khoản.
- Nếu MySQL XAMPP không dùng root mật khẩu rỗng, sửa DB_USER và DB_PASS trong config.php.
- Truy cập: http://localhost/HAPA_MART/

2. TÀI KHOẢN ADMIN MẶC ĐỊNH
Email: admin@hapamart.vn
Mật khẩu: Admin@12345
config.php tự tạo tài khoản này nếu database chưa có tài khoản role admin.
Đăng nhập và thay đổi mật khẩu ngay khi sử dụng thực tế. Không đưa site lên Internet
khi vẫn còn mật khẩu mặc định.

3. CHỨC NĂNG ĐÃ NỐI MYSQL
- Tải sản phẩm, khuyến mãi, đánh giá từ MySQL.
- Đăng ký, đăng nhập, đăng xuất bằng PHP session và password_hash/password_verify.
- Đặt hàng theo transaction, lưu orders/order_items, trừ tồn kho và ghi stock_logs.
- Đánh giá sản phẩm, chat khách hàng/bot.
- Admin: CRUD sản phẩm, nhập kho, cập nhật trạng thái đơn, bật/tắt/thêm khuyến mãi,
  quản lý user, sửa/xóa đánh giá, trả lời chat.
- Giỏ hàng vẫn lưu trên trình duyệt (localStorage); dữ liệu sản phẩm/đơn hàng/tài khoản
  được lưu ở MySQL.

4. KIỂM TRA
- Kiểm tra Apache/MySQL đang chạy.
- Mở http://localhost/HAPA_MART/api.php?action=bootstrap (nếu mở trực tiếp bằng GET,
  API có thể báo Action không hợp lệ; dùng trang index.html để gọi bootstrap đúng cách).
- Nếu báo lỗi kết nối DB: kiểm tra tên database hapa_mart, user/password trong config.php.
- Cần Internet để tải Tailwind CDN, Google Fonts và ảnh sản phẩm Unsplash trong giao diện.

5. GHI CHÚ
Đây là cấu hình chạy local để phát triển/đồ án. Trước khi public Internet cần đổi mật khẩu
admin, bật HTTPS, cấu hình bảo mật session/CSRF, giới hạn upload và rà soát bảo mật tổng thể.
