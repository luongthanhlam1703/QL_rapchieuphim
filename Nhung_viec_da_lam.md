# Những việc đã làm

Dự án tốt nghiệp: xây dựng hệ thống quản lý và đặt vé xem phim cho rạp chiếu phim trên nền tảng web.

Mô hình đang theo: 1 chủ sở hữu - nhiều chi nhánh, không phải SaaS cho nhiều rạp độc lập. Công nghệ chính: Laravel full-stack Blade, tài khoản khách hàng và tài khoản nội bộ tách riêng.

## 1. Kiến trúc và phân quyền

- Khách hàng dùng bảng `users`, guard `web`.
- Nhân viên nội bộ dùng bảng `nhan_vien`, guard `staff`.
- Trang khách hàng và trang nội bộ tách giao diện, route và đăng nhập.
- Staff có các vai trò: `admin`, `chu`, `quan_ly`, `thu_ngan`, `nhan_vien_ban_ve`, `nhan_vien_dich_vu`, `nhan_vien_soat_ve`, `ky_thuat_vien`.
- Middleware nội bộ hiện dùng `auth:staff`, `staff.active`, `staff.role:*`.
- Admin đang có quyền vào nhóm `/admin`.
- Các vai trò vận hành được tách dashboard/route riêng theo nghiệp vụ.

## 2. Phía khách hàng/User đã làm

### Tài khoản và hồ sơ

- Đăng ký, đăng nhập, đăng xuất khách hàng.
- Quên mật khẩu, đặt lại mật khẩu.
- Xác thực email theo Laravel Breeze.
- Cập nhật hồ sơ cá nhân, đổi mật khẩu, xóa tài khoản.
- Xem lịch sử giao dịch.
- Đánh dấu thông báo đã đọc.

### Trang công khai

- Trang chủ hiển thị phim nổi bật.
- Danh sách phim `/phim`.
- Chi tiết phim `/phim/{phim}`.
- Lịch chiếu `/lich-chieu`.
- Danh sách rạp/chi nhánh `/rap`.
- Các trang tĩnh: tin tức, cộng đồng, hỗ trợ.
- Giao diện khách hàng có layout riêng `layouts.user`.

### Phim, lịch chiếu, rạp

- Tìm kiếm/lọc phim theo keyword, trạng thái, tháng, tag, phim sắp chiếu sớm.
- Chi tiết phim hiển thị suất chiếu theo chi nhánh.
- Lịch chiếu có chọn ngày, khu vực, chi nhánh.
- Danh sách rạp có lọc theo khu vực/từ khóa.

### Đặt vé online

- Chọn suất chiếu.
- Chọn ghế theo sơ đồ phòng.
- Khóa ghế đã thanh toán hoặc đang giữ.
- Chọn combo dịch vụ.
- Áp mã giảm giá nếu có.
- Tính tổng tiền ghế, combo, giảm giá.
- Tạo đơn thanh toán online.
- Có màn thanh toán thử.
- Có route return/IPN cho cổng thanh toán.
- Tự hủy giữ ghế online quá hạn.
- Khi thanh toán thành công: cập nhật vé, cập nhật đơn thanh toán, gửi email vé, hiển thị trang thành công.

### Vé của khách hàng

- Xem danh sách vé của tôi.
- Xem chi tiết vé.
- Hiển thị QR/mã vé.
- Hủy vé theo điều kiện.
- Chặn khách xem/hủy vé không thuộc mình.
- Hỗ trợ vé online có `ma_don`.

### Phim xem sau

- Lưu/bỏ lưu phim xem sau.
- Xem danh sách phim đã lưu.

### Đánh giá phim

- Khách hàng chỉ được đánh giá phim khi đủ điều kiện: đã mua vé thanh toán thành công và suất chiếu đã kết thúc.
- Mỗi khách chỉ có 1 đánh giá/phim, gửi lại form sẽ cập nhật đánh giá của chính họ.
- Khách có thể xóa đánh giá của mình.
- Đánh giá mới mặc định `an_hien = true`, tức hậu kiểm, không duyệt trước.
- Trang chi tiết phim chỉ hiển thị đánh giá đang hiện.

## 3. Phía nội bộ/Staff đã làm

### Đăng nhập nội bộ

- Trang đăng nhập riêng `/staff/login`.
- Đăng xuất nội bộ.
- Chặn nhân viên đã nghỉ qua middleware `staff.active`.
- Redirect theo vai trò sau đăng nhập.
- Có trang chọn/tiếp tục vai trò nội bộ.

### Admin

Admin hiện có nhóm route `/admin` và các màn:

- Thống kê tổng quan `/admin/thong-ke`.
- Quản lý phim: danh sách, thêm, sửa, xóa.
- Quản lý chi nhánh: danh sách, thêm, sửa, xóa, đồng bộ phòng và sơ đồ ghế trong chi nhánh.
- Quản lý suất chiếu: danh sách, thêm, sửa, xóa, xóa nhanh, xem/sửa theo chi nhánh, kiểm tra trùng lịch và khóa sửa/xóa khi đã phát sinh nghiệp vụ.
- Quản lý tag: danh sách, thêm, sửa, xóa.
- Quản lý combo dịch vụ: danh sách, thêm, sửa, xóa, upload/xóa ảnh combo.
- Quản lý hạng khách hàng: danh sách, thêm, sửa, xóa, kiểm tra khoảng chi tiêu không chồng lấn.
- Quản lý mã giảm giá: danh sách, thêm, sửa, xóa.
- Quản lý vé: danh sách, lọc/tìm kiếm, xem chi tiết, hủy đặc cách.
- Quản lý tài khoản: danh sách, thêm, sửa, xóa.
- Quản lý đánh giá phim: lọc theo tên phim/tên khách, lọc số sao, lọc trạng thái, ẩn/hiện bằng `an_hien`, xóa vĩnh viễn.
- Admin không được sửa nội dung `binh_luan` hoặc `so_sao` của khách.

### Chủ

- Dashboard riêng `/staff/chu`.
- Xem thống kê tổng hợp theo vai trò Chủ.
- Chủ ở hướng đọc/xem báo cáo, không gán nhiệm vụ duyệt đánh giá.

### Quản lý chi nhánh

- Dashboard riêng `/staff/quan-ly`.
- Quản lý nhân viên trong chi nhánh: danh sách, thêm, sửa, đổi trạng thái.
- Chỉ xử lý nhân viên thuộc chi nhánh mình.
- Chỉ xử lý các vai trò vận hành, không sửa Admin/Chủ/Quản lý khác.
- Quản lý phân ca: danh sách, thêm, sửa, xóa, kiểm tra trùng ca.
- Chỉ phân ca cho nhân viên trong chi nhánh mình.

### Nhân viên bán vé

- Route `/staff/ban-ve`.
- Tìm/chọn suất chiếu tại quầy.
- Chọn ghế cho khách.
- Chọn combo.
- Ghi thông tin khách tại quầy hoặc khách có tài khoản.
- Tạo vé trực tiếp ở trạng thái chờ thanh toán.
- Xem chi tiết vé vừa tạo.
- Chặn ghế đã thanh toán hoặc đang giữ/chờ thanh toán.

### Thu ngân

- Route `/staff/thu-ngan`.
- Xem danh sách vé/đơn chờ thanh toán.
- Tìm kiếm vé.
- Xem chi tiết vé.
- Xác nhận đã thu tiền.
- Hủy vé chờ thanh toán.
- In vé.
- Có thống kê nghiệp vụ thu ngân trong controller/service.

### Nhân viên soát vé

- Route `/staff/soat-ve`.
- Tra cứu vé theo mã.
- Xác nhận soát vé.
- Xác nhận theo đơn thanh toán.
- Chặn vé sai trạng thái, vé đã hủy, vé đã soát.
- Kiểm tra quyền theo chi nhánh.

### Nhân viên dịch vụ

- Route `/staff/dich-vu`, `/staff/dich-vu/tra-cuu`, `/staff/dich-vu/{veCombo}/giao` đã nối vào `Staff\DichVuController`.
- Xem danh sách combo cần giao trong chi nhánh của mình.
- Tra cứu vé có combo theo mã vé/email/SĐT.
- Đánh dấu đã giao combo.
- Ghi nhận nhân viên giao bằng `ve_combo.giao_boi_id`.
- Chặn nhân viên dịch vụ chưa được phân công chi nhánh.
- Chặn giao combo ngoài chi nhánh.
- Có thống kê cá nhân "Hôm nay của tôi".
- Dashboard Quản lý có bảng "Dịch vụ theo nhân viên".

### Kỹ thuật viên

- Route `/staff/ky-thuat`, `/staff/ky-thuat/bao-loi`, `/staff/ky-thuat/{baoTri}/trang-thai` đã nối vào `Staff\KyThuatController`.
- Xem danh sách sự cố/bảo trì trong chi nhánh của mình.
- Tạo báo lỗi phòng/ghe.
- Form báo lỗi chỉ liệt kê phòng và ghế thuộc chi nhánh của kỹ thuật viên.
- Cập nhật trạng thái `dang_xu_ly` hoặc `da_sua`.
- Ghi nhận người xử lý cuối cùng bằng `bao_tri.nhan_vien_xu_ly_id`.
- Hiển thị tên người xử lý trong danh sách báo lỗi nếu có.
- Chặn kỹ thuật viên chưa được phân công chi nhánh.
- Chặn thao tác báo lỗi ngoài chi nhánh.
- Giữ nguyên luồng hiện tại: tạo báo lỗi thì phòng chuyển `bao_tri`, khi hết lỗi mở thì phòng chuyển `hoat_dong`.
- Có thống kê cá nhân "Hôm nay của tôi".
- Dashboard Quản lý có bảng "Kỹ thuật viên theo nhân viên".

### Ca của tôi

- Staff có route `/staff/ca-cua-toi`.
- Nhân viên xem lịch làm việc của mình theo khoảng ngày.

## 4. Database/migration/model/service đã có

Các nhóm dữ liệu chính đã có:

- Khách hàng `users`.
- Nhân viên nội bộ `nhan_vien`.
- Chi nhánh, khu vực.
- Phòng chiếu.
- Ghế và sơ đồ ghế.
- Phim.
- Tag phim.
- Suất chiếu.
- Vé.
- Đơn thanh toán online.
- Combo dịch vụ và vé-combo.
- Đánh giá phim.
- Phim xem sau.
- Hạng khách hàng.
- Mã giảm giá.
- Phân ca.
- Bảo trì.
- Notifications.

Các service chính:

- `SuatChieuKhaDungService`: kiểm tra suất chiếu có thể bán/soát không, trùng lịch, trạng thái rạp/phòng.
- `PaymentGatewayService`: tạo URL/xác thực thanh toán.
- `GiuGheService`: hủy vé giữ quá hạn.
- `GiamGiaService`: tính giảm giá voucher và giảm giá đầu tháng.
- `DanhGiaPhimService`: kiểm tra điều kiện đánh giá phim.
- `ThongKeService`: thống kê doanh thu, vé, combo, giảm giá, nhân viên theo nghiệp vụ.

## 5. Kiểm thử hiện tại

Đã chạy `php artisan test` thành công.

Kết quả gần nhất:

```text
44 passed, 116 assertions
```

Test đã có cho:

- Auth/profile mặc định của Breeze, đã cập nhật theo app dùng `username`.
- Service suất chiếu khả dụng.
- Admin quản lý đánh giá:
  - chỉ Admin vào được trang duyệt đánh giá
  - lọc theo phim/khách/số sao/trạng thái
  - toggle chỉ đổi `an_hien`, không sửa nội dung/số sao
  - xóa vĩnh viễn đánh giá
- Nhân viên dịch vụ:
  - chặn nhân viên không có chi nhánh
  - chặn vai trò khác truy cập
  - chỉ xem/tra cứu combo trong chi nhánh
  - chặn giao combo ngoài chi nhánh
  - chống giao combo 2 lần
  - ghi nhận `giao_boi_id`
  - dashboard Quản lý hiển thị thống kê dịch vụ
- Kỹ thuật viên:
  - chặn kỹ thuật viên không có chi nhánh
  - chặn vai trò khác truy cập
  - chỉ xem phòng/ghế/sự cố trong chi nhánh
  - tạo báo lỗi và redirect đúng route
  - chặn cập nhật sự cố ngoài chi nhánh
  - ghi nhận `nhan_vien_xu_ly_id`
  - phòng mở lại khi hết lỗi mở
  - dashboard Quản lý hiển thị thống kê kỹ thuật

## 6. Việc còn lại nên làm tiếp

Ưu tiên gần:

1. Rà lại sidebar/link nội bộ để các màn đã có controller/view đều truy cập được.
2. Chạy thử thực tế theo đủ vai trò nội bộ bằng dữ liệu demo.
3. Cập nhật tài liệu báo cáo theo trạng thái code mới, không dựa vào ghi chú cũ.
4. Nếu cần nâng cấp sau: tách luồng bảo trì phòng/ghe chi tiết hơn theo nghiệp vụ cuối cùng đã chốt.

Ưu tiên sau:

- Làm đẹp thêm login/register/profile và các màn vé.
- Bổ sung test cho đặt vé online, bán vé tại quầy, thu ngân, soát vé.
- Rà nghiệp vụ mã giảm giá/hạng khách hàng với dữ liệu demo.
- Chuẩn hóa lại tên route/view nếu muốn tài liệu và code thống nhất hơn.
