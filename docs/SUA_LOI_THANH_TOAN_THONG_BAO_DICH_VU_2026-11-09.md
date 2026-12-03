# Sửa hai lỗi sau audit mua tại quầy — 09/11/2026

## 1. Không cộng trùng chi tiêu/tích điểm
- Controller không dùng trạng thái của model gắn route để quyết định cộng điểm trong transaction. Đọc lại đơn và khóa toàn bộ vé theo thứ tự ID, gồm cả vé đã thanh toán; lượt chờ khóa sẽ kiểm tra lại trạng thái sau khi lấy được khóa.
- Chỉ nhận đơn mà tất cả vé còn chờ thanh toán, đúng chi nhánh và còn được bán. Không dùng fallback sang vé cũ khi truy vấn vé chờ rỗng. Đơn đã xử lý/hủy bị từ chối, không ghi đè giờ hoặc người thu.
- Cập nhật có điều kiện, kiểm tra số dòng thực sự chuyển trạng thái, sau đó mới cộng đúng tổng tiền các vé vừa khóa vào tài khoản khách đã khóa. Đơn không có ma_dat_ve cũ dùng khóa theo ID vé.
- Nhóm vé cùng đơn được khóa theo thứ tự thống nhất, không khóa ghế được chọn trước rồi mới đi khóa các ghế khác. Transaction có retry deadlock tối đa 3 lần; điểm và thông báo trong lần thất bại đều rollback.
- Giữ tên nhận đồ, snapshot phiếu và trang in hiện tại. Luồng Thu ngân vẫn không xác nhận đơn online thủ công; bỏ nhánh online không thể tới trong transaction cũ.

## 2. Thông báo Dịch vụ sau thanh toán có combo
- Sau khi chuyển trạng thái thành công, lấy toàn bộ combo trong các vé của đơn; tạo 1 database notification theo mã đơn cho mỗi nhân viên Dịch vụ đang làm việc tại cùng chi nhánh.
- Không chỉ giới hạn người đang trong ca: nhân viên còn làm việc có thể đọc khi đến ca sau. Không gửi cho chi nhánh khác, tài khoản đã nghỉ, Thu ngân hoặc đơn không combo.
- Nội dung gồm mã đơn, tên nhận đồ, từng món/số lượng; có liên kết Mở đơn và chuẩn bị combo.
- Dùng StaffNotification database hiện có, ghi cùng transaction thanh toán/điểm. Chỉ thấy thông báo khi commit; lỗi ghi thông báo thì toàn bộ thanh toán, điểm và thông báo rollback, không tạo đơn đã thu tiền nhưng mất sự kiện.
- Xác nhận lặp không đi tới bước cộng điểm/gửi thông báo, nên không gửi trùng theo đơn, kể cả request giữ model cũ từ một ghế khác trong đơn.
- Trang Dịch vụ thêm banner số thông báo đơn combo chưa đọc và cập nhật bộ đếm menu trong chu kỳ lấy dữ liệu 10 giây. Liên kết từ hộp thoại mở đơn bằng cập nhật nội dung. Không có WebSocket hoặc âm thanh; khi tab bị ẩn hoặc đang nhập bộ lọc, polling hiện có tạm dừng.

## Kết quả kiểm tra
- Bộ PHP mặc định: 174 test qua, 1538 assertions. Có test tên khách, 2 ghế, khách thành viên, model cũ của ghế khác, 2 nhân viên Dịch vụ trong chi nhánh (một người ngoài ca), người đã nghỉ/ngoài chi nhánh, không combo, hủy trước khi request cũ chạy, đọc thông báo và lỗi notification rollback toàn bộ.
- 7 JavaScript test qua; JS syntax, PostCSS và git diff --check qua.
- Reproducer cũ docs/audits/CounterPaymentRaceAuditTest.php: nay 1 test qua/3 assertions; output expected=90000 actual=90000, trước sửa actual=180000.
- Chưa bắn hai request MySQL đồng thời thực; đã tái hiện và kiểm tra request giữ trạng thái cũ trong SQLite, cùng xác nhận tuần tự HTTP trên MySQL. Chưa thử tương tác browser/camera/máy in vật lý trong lần sửa này.

## Kiểm tra HTTP local sau sửa
- Chạy qua Bán vé #78 → Thu ngân #77 → Dịch vụ #79, chi nhánh 1010, suất #3880. Tạo thêm ca demo #28 cho Bán vé vì ca #23 đã hết lúc 12:00; không sửa ca cũ.
- CV000035 / vé #35, FIX0911 Thông báo combo: đã thanh toán, có combo; thông báo của Dịch vụ #79 tăng 1, banner xuất hiện. Xác nhận lại tăng 0, giữ nguyên giờ thu.
- CV000036 / vé #36, FIX0911 Không combo: đã thanh toán, không combo; thông báo tăng 0, xác nhận lại tăng 0.
- Đối chiếu tất cả bản ghi vé có trước lượt chạy: giữ nguyên. Đã đăng xuất các phiên test riêng. Dữ liệu gốc storage/app/private/test-backups/payment-fix-20261109.json không vào Git/ZIP.
- Không gửi bù thông báo cho các đơn cũ đã thanh toán; không tự sửa điểm dữ liệu lịch sử. Lỗi nhân đôi trước đó chỉ được mô phỏng trong DB test, không trên khách local.

## Phạm vi triển khai
- Sửa ThuNganController, banner Dịch vụ, partial thông báo, public JS điều hướng và CSS; bổ sung test hồi quy. Không có migration hoặc thư viện mới.
- Máy này Ctrl+F5. Máy khác php artisan view:clear; riêng bước này không cần build mới vì không sửa resources/js. Nếu chép cả ZIP tích lũy trước đó vẫn npm.cmd run build cho phần camera.
- Chưa làm hai đề xuất P2: trạng thái chuẩn bị và bộ lọc ngày hàng đợi. Hai vấn đề P1 đã xử lý theo phạm vi yêu cầu.
- Đã cập nhật UPDATE_NOTES.md, update.zip, review.zip; không git add/commit/push.
