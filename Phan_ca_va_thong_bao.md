# Phân ca và thông báo nhân viên

## Quản lý

- Phạm vi quản lý lấy từ chi_nhanh_id của tài khoản đã đăng nhập. Tham số gửi từ trình duyệt không được phép đổi sang chi nhánh khác.
- Toàn bộ khu vực quản lý kiểm tra chi nhánh tại máy chủ; sửa ID nhân viên, ca làm hoặc sự cố trên URL không cho phép truy cập chéo chi nhánh.
- Tài khoản quản lý chưa được phân công chi nhánh không được truy cập các chức năng quản lý. Quản lý không có quyền vào khu vực admin hoặc chủ.
- Tổng quan và thống kê chỉ lấy nhân viên, vé, doanh thu, phim có suất chiếu và sự cố của chi nhánh được phân công.

- Vào Phân ca để tạo, sửa, chuyển hoặc xóa ca trong chi nhánh đang quản lý.
- Mỗi thay đổi ca tạo thông báo lưu trong tài khoản nhân viên. Khi chuyển ca cho người khác, cả người cũ và người mới nhận thông báo.
- Vào Gửi thông báo để gửi cho một nhân viên hoặc toàn bộ nhân viên đang làm việc trong chi nhánh. Không gửi sang chi nhánh khác.
- Vào Nhân sự & ca làm: tab Hôm nay hiển thị ca dự kiến, giờ vào/ra thực tế, người chưa bắt đầu và số yêu cầu chờ duyệt. Tab Hồ sơ nhân viên dùng để thêm/sửa/ngừng hoặc khôi phục tài khoản.
- Tab Lịch & phân ca mặc định hiển thị lịch tuần, có tuần trước/sau, chọn ngày và nút + Ca ở từng ô trống để điền sẵn nhân viên/ngày. Có thể chuyển sang danh sách theo ngày để xem nhân viên chưa được xếp ca.
- Tab Duyệt yêu cầu cho phép duyệt hoặc từ chối xin nghỉ/chuyển ca. Từ chối bắt buộc nhập phản hồi; nhân viên nhận thông báo kết quả.
- Khi chuyển ca, người nhận phải đang làm việc, cùng vai trò và cùng chi nhánh. Hệ thống kiểm tra trùng giờ tại thời điểm duyệt. Đây là chuyển một ca cho đồng nghiệp, không phải hoán đổi hai ca tự động.
- Yêu cầu chỉ áp dụng cho ca đi làm chưa đến giờ bắt đầu. Nếu lịch bị thay đổi/xóa sau khi gửi, không được duyệt theo lịch cũ; quản lý có thể từ chối để nhân viên gửi lại.
- Không sửa/xóa ca đã ghi nhận bắt đầu hoặc kết thúc, nhằm giữ lịch sử làm việc. Không suy luận chuyên cần từ trạng thái online hoặc đăng nhập.
- Gửi thông báo → Đã gửi & trạng thái đọc: theo dõi từng người nhận. Đã đọc là lúc nhân viên đánh dấu đã đọc, số liệu cập nhật khi tải trang.

## Nhân viên

- Vẫn đăng nhập và xem trang nghiệp vụ, Ca của tôi và Thông báo khi chưa có ca hoặc ngoài giờ ca.
- Các thao tác tạo đơn, hủy đơn, xác nhận thanh toán, giao dịch vụ, soát vé, báo lỗi, cập nhật sửa chữa và in vé bị kiểm tra giờ ca tại máy chủ.
- Ngoài ca, thao tác bị từ chối với thông báo “Chưa vào ca làm việc”. Dữ liệu nghiệp vụ không được ghi.
- Việc đọc và đánh dấu thông báo đã đọc, duy trì phiên và đăng xuất vẫn được phép ngoài ca.
- Vào Ca của tôi để bấm Bắt đầu ca khi đến giờ. Chỉ bắt đầu một lần; Kết thúc ca dừng quyền thao tác và không thể bắt đầu lại ca đó. Ca quên kết thúc vẫn hiển thị nút kết thúc kể cả đã hết giờ hoặc sang ngày khác.
- Mở Xin nghỉ / đổi ca ở ca tương lai để gửi lý do và người nhận ca (nếu đổi ca). Có thể gửi ngoài giờ làm. Lịch giữ nguyên cho đến khi được quản lý duyệt; xem kết quả và phản hồi ở Yêu cầu đã gửi.
- Mục Thông báo hiển thị số chưa đọc; danh sách và số lượng được cập nhật khi tải trang. Mỗi người chỉ xem và đánh dấu thông báo của chính mình.

## Cách tính giờ

- Áp dụng cho bán vé, thu ngân, dịch vụ, soát vé và kỹ thuật. Quản lý, chủ và admin không bị giới hạn theo ca.
- Ca phải thuộc nhân viên và chi nhánh hiện tại, đúng ngày, có trạng thái Đi làm.
- Chỉ được thao tác sau khi bấm Bắt đầu ca, chưa bấm Kết thúc ca, và còn trong khung giờ dự kiến. Ví dụ ca 09:00–12:00: từ 09:00 có thể bắt đầu ca, từ 12:00 bị chặn dù chưa bấm kết thúc.
- Giờ sử dụng múi giờ cấu hình của ứng dụng, mặc định Asia/Ho_Chi_Minh. Biểu mẫu hiện tại chỉ nhận ca kết thúc trong cùng ngày.
- Kiểm tra lại trên mỗi yêu cầu thao tác; phiên đăng nhập đang mở không giúp bỏ qua giờ hết ca.
- Dùng bảng notifications hiện có. Migration 2026_10_30_000001_add_staff_attendance_and_shift_requests thêm giờ vào/ra vào phan_ca và bảng yeu_cau_ca; đã áp dụng vào database của dự án này. Bản mã nguồn chép sang môi trường khác cần chạy php artisan migrate.

## Mã nguồn và kiểm thử

- EnsureStaffOnShift: chặn thao tác ngoài ca cho các nhóm route nghiệp vụ.
- NhanVien::dangTrongCa(): xác định ca hiện tại.
- PhanCaController và StaffNotification: ghi thông báo cùng transaction khi thay đổi lịch ca.
- ThongBaoController: hộp thông báo riêng và gửi thông báo theo chi nhánh.
- StaffShiftNotificationTest: kiểm tra đăng nhập ngoài ca, giờ bắt đầu/kết thúc, trạng thái nghỉ, chi nhánh, quyền riêng tư và thông báo khi thay đổi ca.
- StaffHumanResourcesTest: kiểm tra bắt đầu/kết thúc ca, xin nghỉ, chuyển ca, lịch thay đổi, trùng giờ, quyền chi nhánh, bảo vệ lịch sử và theo dõi trạng thái đọc.

Bản sao các file liên quan được cập nhật trong Ma_nguon_do_an, giữ nguyên đường dẫn tương đối. Ứng dụng chạy từ mã nguồn ở thư mục dự án gốc.
