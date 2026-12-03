# Rà soát luồng Bán vé → Thu ngân → Dịch vụ (08/11/2026)

## Thay đổi
- Bán vé nhập tên khách/tên gọi nhận đồ tùy chọn, tối đa 100 ký tự. Dùng trường khach_ten hiện có và snapshot bill_ten_khach, không cần migration.
- Tên nhập ưu tiên cho việc nhận đồ; để trống dùng tên tài khoản nếu tra được SĐT, nếu không là Khách tại quầy. Không đổi tên tài khoản khách.
- Phiếu bán vé và danh sách/chi tiết thu ngân hiển thị tên. Xác nhận thanh toán giữ tên này.
- Combo chỉ xuất hiện ở Dịch vụ khi vé đã thanh toán; danh sách tự lấy dữ liệu mỗi 10 giây khi đang mở tab và không nhập bộ lọc.
- Danh sách Dịch vụ hiện mã đơn, mã vé và tên khách. Tìm theo mã đơn hoặc tên; tra cứu mã đơn gom combo các vé cùng đơn, cùng nguồn đặt và chi nhánh, chỉ vé đã thanh toán.
- Trang tra cứu Dịch vụ có phiếu chuẩn bị 80 mm: tên khách, mã đơn và các combo/số lượng. Không in email/SĐT. Đây là phiếu chuẩn bị, chưa phải tem dán chuyên dụng.
- Giữ thao tác xác nhận giao từng dòng combo và chặn giao lặp hiện có. Chưa bổ sung trạng thái chuẩn bị/tồn kho/camera Dịch vụ.

## Test mới (SQLite in-memory)
1. Tên khách nhập có khoảng trắng được chuẩn hóa, lưu trên hai vé cùng đơn và phiếu bán vé.
2. Trước thanh toán: Dịch vụ không thấy tên/đơn, tra mã đơn không trả vé; Thu ngân thấy đúng tên.
3. Sau thanh toán: tên không bị ghi đè, Dịch vụ thấy tên và mã đơn, tra cứu lấy đủ combo trên các ghế.
4. Xác nhận giao lưu đúng người giao; giao lần hai bị chặn.
5. Tên dài hơn 100 ký tự bị từ chối, không sinh vé; để trống tên vẫn bán được.
6. Tên nhận đồ khác tên tài khoản giữ nguyên sau thanh toán, không sửa tài khoản.
- Tổng: 168 PHP test qua, 1451 assertions; 4 test JavaScript qua. CSS parse/JS syntax/git diff --check qua. Chưa kiểm tra máy in hoặc camera vật lý.

## Dữ liệu local đã làm mới sau khi người dùng chọn phạm vi
- Người dùng chọn chỉ xóa đơn test tại quầy chi nhánh RIO Hoà Khánh (1010).
- Đã sao lưu đầy đủ 6 vé và các dòng ve_combo liên quan trước khi xóa 5 đơn CV000017, CV000018, CV000020, CV000021, CV000022 trong transaction. Không có vé liên kết tài khoản khách trong phạm vi xóa; không chỉnh điểm khách.
- Bản sao lưu riêng: `storage/app/private/test-backups/counter-1010-20261108-163354.json`. Không nằm trong Git hoặc ZIP. Kết quả chạy: `storage/app/private/test-backups/latest-flow-1010.json`.
- Tạo các đơn qua HTTP/CSRF thật: Bán vé DEMO #78, Thu ngân DEMO #77, Dịch vụ DEMO #79, suất #3629 lúc 18:00 ngày 08/11/2026. Dùng phiên tạm riêng và đăng xuất sau khi xong.

| Mã đơn | Tên khách | Ghế | Tổng tiền | Tình huống để test tiếp |
|---|---|---|---|---|
| CV000023 | DEMO An | A1 | 135.000 đ | Chờ thu tiền; có combo, chưa xuất hiện tại Dịch vụ |
| CV000024 | DEMO Bình | A2, A3 | 295.000 đ | Đã trả tiền; 2 loại combo, chờ giao tại Dịch vụ |
| CV000026 | DEMO Chi | A4 | 115.000 đ | Đã trả tiền và giao combo; xem bộ lọc Đã giao |
| CV000027 | DEMO Dũng | A5 | 90.000 đ | Đã trả tiền, không combo; không xuất hiện tại Dịch vụ |
| CV000028 | DEMO Hà | A6 | 135.000 đ | Đã hủy trước thu tiền; không xuất hiện tại Dịch vụ |

- Kiểm tra trực tiếp: tên giữ nguyên qua thanh toán; phiếu và vé trả tiền hiển thị; tra mã đơn Dịch vụ có đủ món; giao lưu đúng nhân viên; đơn chưa trả tiền/không combo/đã hủy không xuất hiện trong hàng chờ dịch vụ.
- Đối chiếu toàn bộ bản ghi vé ngoài phạm vi trước/sau: không thay đổi đơn ở chi nhánh khác. Chưa thao tác camera/máy in thật; không gọi cổng thanh toán.
- Dữ liệu MySQL mới không được đóng trong ZIP. Chép ZIP sang máy khác không tự sinh các đơn demo này. Các test SQLite vẫn chạy độc lập.

## Triển khai
- Lần này không cần migration hoặc build mới (view/public JS/CSS/PHP). Nếu chép cả gói chưa commit trước đó vẫn chạy npm.cmd run build cho camera Thu ngân; php artisan view:clear nếu có cache và Ctrl+F5.
- Không có dữ liệu DB trong ZIP. Chưa commit/push.
