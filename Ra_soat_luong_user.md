# Rà soát và đồng bộ giao diện khách hàng — 23/10/2026

Phạm vi: ứng dụng Laravel ở thư mục gốc; không chỉnh bản sao `update/`. Rà code, biên dịch Blade, build tài nguyên và kiểm thử HTTP/nghiệp vụ trên SQLite trong bộ nhớ. Không chạy giao dịch ngân hàng hay gửi email thật.

## Giao diện đã đồng bộ

Tất cả trang dùng `layouts.user` hiện tự nhận giao diện chung, không cần từng trang tự nạp CSS. Các trang xác thực cũng dùng chung layout này. Tông màu: đỏ rượu vang, kem, vàng nâu; nút, khung nội dung, menu tài khoản, thông báo và footer thống nhất. CSS và JavaScript công khai có tham số phiên bản theo thời gian sửa file để tránh giữ giao diện cũ trong cache.

| Luồng | Thay đổi |
| --- | --- |
| Trang chủ, phim, lịch chiếu, rạp | Giữ bố cục đã thiết kế; dùng chung tài nguyên giao diện. Xóa menu và route Tin tức/Cộng đồng. |
| Đăng nhập, đăng ký, quên/đặt lại/xác nhận mật khẩu, xác minh email | Khung hai cột với hình rạp, nội dung tông kem, liên kết đăng nhập/đăng ký; trên điện thoại chuyển một cột. |
| Chi tiết phim, trailer, suất chiếu, đánh giá | Đồng bộ khung phim, nhóm rạp, nút giờ chiếu, form và danh sách đánh giá. |
| Chọn ghế và combo | Tiến trình ba bước; phân biệt thường/VIP/đôi/đã đặt/đang chọn; hỗ trợ dùng bàn phím; hiển thị ghế và tạm tính theo lựa chọn. |
| Thanh toán | Tiến trình đặt vé, thời gian giữ chỗ, thông tin rạp/phòng/ngày/giờ; khung dịch vụ, người nhận vé và ưu đãi thống nhất. Hết thời gian thì khóa nút tiếp tục; backend vẫn kiểm tra lại. |
| Cổng mô phỏng | Đồng bộ khung đơn, lựa chọn thanh toán và thông báo môi trường thử nghiệm; không đổi màu đen/trắng của QR vé. |
| Kết quả đặt vé và chi tiết vé | Trạng thái thành công/rỗng rõ ràng, QR, bảng hóa đơn, thông tin hủy và hướng quay lại. |
| Tài khoản, ảnh đại diện, đổi mật khẩu | Đồng bộ bìa, hạng thành viên, thanh tiến độ, trường thông tin và hộp căn ảnh. Lỗi đổi mật khẩu tự mở phần form tương ứng. |
| Vé của tôi, phim đã lưu, lịch sử giao dịch | Đồng bộ thẻ, trạng thái, phân trang; bổ sung tiêu đề và số lượng; có liên kết lịch sử trong menu tài khoản. |
| Hỗ trợ | Hướng dẫn đặt vé, nhận vé, giữ chỗ, hủy vé và cách xử lý khi giao dịch chưa cập nhật. |

## Lỗi nghiệp vụ/trạng thái đã sửa

1. Trang kết quả không còn báo thành công khi không có vé đã thanh toán.
2. Mở lại checkout của vé đã trả tiền chuyển tới biên nhận; vé đã hủy/hết hạn không tiếp tục hiện form thanh toán.
3. Ghế gửi lên phải khác nhau và thuộc đúng phòng. Ghế đang được người khác giữ tiếp tục bị chặn tại backend.
4. Các vé cùng lần đặt có chung mã đơn ngay khi giữ chỗ. Nút thanh toán trong danh sách và chi tiết vé lấy đủ ghế đang chờ của đơn.
5. Chặn gộp các suất chiếu khác nhau vào một lần thanh toán.
6. Lịch sử loại trừ vé đã có bản ghi thanh toán để không ghi trùng. Khi chưa có giao dịch online, việc ghép lịch sử từ vé không còn gây lỗi `stdClass::getKey()`.
7. Vé quá hạn được cập nhật khi mở danh sách, chi tiết vé hoặc lịch sử giao dịch. Khung thanh toán có đồng hồ hiển thị hạn giữ chỗ thực tế.
8. Chọn gợi ý mã giảm giá điền vào ô nhập đang hiển thị, thay vì nhầm trường ẩn của form thanh toán.
9. Cổng mô phỏng bị chặn khi bật VNPAY. Thiếu cấu hình VNPAY không còn tự chuyển sang mô phỏng nếu cờ bật đang là `true`.
10. Callback trình duyệt kiểm tra chữ ký và số tiền; callback không xác thực không đổi trạng thái đơn. Đơn đã thanh toán không bị hạ trạng thái vì callback thất bại đến sau.
11. Khóa bản ghi đơn khi hoàn tất thanh toán. Đơn thiếu vé chờ hợp lệ hoặc hết hạn không được phát vé. Trạng thái lỗi/hết hạn được lưu trước khi trả thông báo, tránh rollback rồi báo lỗi 500 cho khách.
12. Nút hủy phản ánh điều kiện vé chưa soát và còn ít nhất hai tiếng. Hủy giữ bản ghi; không triển khai hoàn tiền tự động.
13. Đánh giá phim qua nửa đêm chỉ được phép sau giờ kết thúc ở ngày tiếp theo.

## Kết quả kiểm tra

- `php artisan test --filter=UserJourneyTest`: **19 đạt, 171 assertions**. Bao gồm thành viên chọn nhiều ghế và combo → thanh toán mô phỏng → QR → lịch sử; khách vãng lai; cách ly khách/tài khoản; giữ chỗ hết hạn; ghế trùng/sai phòng/đã giữ; hủy vé; callback không hợp lệ; cổng test; phim đã lưu; đánh giá qua nửa đêm; trang công khai và lỗi mật khẩu.
- Bộ test xác thực và tài khoản hiện có tiếp tục đạt.
- `php artisan test --compact`: **79 đạt, 2 lỗi, 420 assertions**.
- `php artisan view:cache`: thành công.
- `npm.cmd run build`: thành công, Vite đã tạo bản build mới.
- Phân tích cú pháp ba stylesheet bằng PostCSS và `node --check public/js/user-flows.js`: đạt.

Hai ca lỗi còn lại thuộc `tests/Feature/StaffKyThuatTest.php`, không chỉnh trong đợt giao diện user:

- `technician_creates_report_and_redirects_to_list`: test chờ phòng chuyển sang `bao_tri`, thực tế còn `hoat_dong`.
- `status_updates_record_handler_and_reopen_room_when_all_issues_done`: test chờ báo trì sang `dang_xu_ly` và ghi người xử lý, thực tế vẫn `moi`.

## Giới hạn xác minh

- Chưa kiểm tra trực quan hoặc thao tác bằng trình duyệt/điện thoại trong đợt này. Kiểm thử HTTP không xác nhận được ảnh tải từ bên ngoài, kéo/cắt avatar, vị trí hiển thị, chọn ghế bằng bàn phím hay đồng hồ chạy thực tế trên thiết bị.
- Thanh toán end-to-end dùng cổng mô phỏng; kiểm tra callback bằng yêu cầu giả lập. Chưa giao dịch qua VNPAY sandbox của ngân hàng, chưa kiểm chứng cấu hình merchant đang triển khai.
- Email được fake trong test, không xác nhận khả năng gửi của SMTP thật hoặc chất lượng bản email trên từng ứng dụng mail.
- Chưa kiểm thử tải đồng thời nhiều khách trên MySQL thực tế. Test SQLite trong bộ nhớ xác nhận các nhánh nghiệp vụ, không thay thế kiểm thử cạnh tranh giao dịch trên môi trường triển khai.
- Hoàn tiền vẫn do nhân viên xem xét theo nghiệp vụ hiện có; không tự động hoàn tiền khi hủy vé. Mua dưới tư cách khách vãng lai dựa trên phiên trình duyệt và thông tin nhận vé, chưa có luồng gắn vé vãng lai vào tài khoản sau đăng nhập.
