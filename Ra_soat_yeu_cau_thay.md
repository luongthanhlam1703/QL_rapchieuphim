# Rà soát yêu cầu sau báo cáo — 21/10/2026

Phạm vi: đọc code Laravel tại thư mục gốc và chạy bộ test hiện có. Không đánh giá bản sao `update/`. Chưa sửa chức năng, chưa kiểm thử camera trên thiết bị, chưa kiểm tra trực tiếp cấu trúc database đang triển khai. Các nhận định về khóa ngoại dựa trên migrations trong source.

## 1. Kết quả đối chiếu

| Yêu cầu | Hiện trạng | Việc cần làm |
| --- | --- | --- |
| Chọn số người trước, giới hạn ghế tương ứng | Chưa có trường số người trong luồng web và bán tại quầy. Backend chỉ yêu cầu mảng ghế có ít nhất một phần tử. | Thêm số người, kiểm tra sức chứa ghế ở cả giao diện và backend, lưu vào đơn. |
| Cá nhân/tổ chức đặt bao phòng | Chưa thấy model, migration, route hay controller chuyên biệt. | Bổ sung yêu cầu thuê phòng, báo giá, duyệt, giữ lịch, thanh toán và hoàn tất. |
| Không xóa dữ liệu đã phát sinh, kể cả admin | Có bảo vệ từng phần, còn đường xóa lịch sử và xóa dây chuyền. | Ưu tiên cao nhất: chặn xóa nghiệp vụ và các dữ liệu cha đã được sử dụng. |
| Nhân viên chỉ thao tác trong chi nhánh của mình | Đã có nhiều kiểm tra tại controller và một số test phân quyền. | Bổ sung test đầy đủ cho bán vé, thu ngân, soát vé, phân ca, thống kê; xác định quyền toàn hệ thống của admin/chủ. |
| Sửa quét QR | Đã có ZXing, mở/tắt camera và tra cứu thu ngân/soát vé. Chưa xác minh lỗi camera thực tế. | Thống nhất mã đơn/mã vé và kiểm thử từng luồng; kiểm tra HTTPS/quyền camera trên điện thoại. |
| Ưu đãi riêng theo hạng khách | Đã có hạng theo chi tiêu và ưu đãi đơn đầu tháng; đồng thời còn voucher chung. | Dùng chính sách theo hạng làm luồng chính, bỏ hoặc giới hạn voucher chung theo yêu cầu mới. |
| Giao diện web | Có giao diện Blade; chưa rà trực quan trong đợt này. | Để sau chức năng; hiện chỉ chỉnh các thành phần cần thiết cho luồng mới. |
| App điện thoại | Chưa thấy dự án mobile hoặc nhóm API riêng trong source đã rà. Routes hiện chủ yếu phục vụ Blade và session. | Chốt nghiệp vụ trước, sau đó thiết kế API và giao diện mobile dùng chung backend. |

## 2. Các phát hiện cần ưu tiên

### 2.1. Bảo toàn lịch sử chưa đạt yêu cầu

- `app/Http/Controllers/Admin/PhimController.php`, `destroy()`: xóa phim trực tiếp, còn xóa poster trước khi xóa bản ghi. Chưa kiểm tra phim đã có suất/vé.
- Migrations định nghĩa chuỗi cascade từ phim → suất chiếu → vé và chi nhánh → phòng → suất chiếu. Vì vậy xóa dữ liệu cha có thể kéo theo lịch sử vé nếu database triển khai giữ các khóa này.
- `Admin/ChiNhanhController.php`, `destroy()` và `dongBoPhong()`: điều kiện chặn dựa trên suất đang/sắp chiếu. Chi nhánh hoặc phòng chỉ còn suất quá khứ vẫn đi được đến lệnh xóa.
- `Admin/SuatChieuController.php`, `destroy()` và `bulkDestroy()`: chặn suất có vé hoặc đang chiếu, nhưng còn cho xóa suất đã chiếu không có vé.
- `Staff/PhanCaController.php`, `xoa()`: xóa ca trực tiếp, chưa chặn ca đã diễn ra. `capNhat()` cũng chưa có khóa sửa lịch sử theo thời gian.
- `Admin/TaiKhoanController.php`: đã chặn xóa khách có vé; khi xóa nhân viên mới kiểm tra ca làm và báo bảo trì, chưa kiểm tra toàn bộ lịch sử bán/thu/soát/giao dịch vụ.
- `ProfileController.php`, `destroy()`: khách tự xóa tài khoản được. Migration khách vãng lai chuyển liên kết vé/thanh toán sang `nullOnDelete`, nên không đồng nghĩa xóa vé, nhưng có thể mất liên kết tra cứu khách. Cần quy định ẩn danh/khóa tài khoản phù hợp.
- Đã làm đúng một phần: combo từng bán không được xóa; vé hủy/quá hạn được đổi trạng thái và giữ bản ghi.

Hướng sửa đề xuất:

1. Với vé, thanh toán, soát vé, giao dịch vụ và lịch sử đã xảy ra: giữ bản ghi; điều chỉnh bằng trạng thái/lý do/người thực hiện/thời điểm. Hoàn tiền cần bản ghi riêng, không xóa giao dịch gốc.
2. Với phim, chi nhánh, phòng, ghế, combo đã được dùng: ngừng hoạt động/ngừng bán/ẩn khỏi danh sách đặt mới. Chỉ cho xóa dữ liệu tạo nhầm chưa có liên kết và chưa diễn ra.
3. Chặn tại backend và bổ sung migration thay khóa ngoại cascade phù hợp. Không chỉ ẩn nút xóa. Soft delete đơn thuần chưa ngăn mọi đường xóa dây chuyền.
4. Giữ thông tin tại thời điểm giao dịch. Vé hiện đã có nhiều trường `bill_*`; cần kiểm tra lịch sử vẫn hiển thị đúng khi đổi tên phim/phòng/giá/chính sách.
5. Xác định rõ phạm vi “dữ liệu đã xảy ra”: ưu tiên nghiệp vụ và lịch sử vận hành. Đánh giá người dùng hiện có chức năng xóa vĩnh viễn và test tương ứng; nên chốt việc ẩn hay xóa đánh giá trước khi mở rộng quy định sang nội dung này.

### 2.2. Số người phải tính theo sức chứa ghế

Căn cứ: `DatVeController::xacNhan()`, `Staff/BanVeController::luu()`, hai view `chon_ghe.blade.php`.

Luồng đề xuất: chọn suất → nhập số người → chọn đủ chỗ → chọn dịch vụ → xem giá/ưu đãi → thanh toán → nhận vé.

- Backend bắt buộc số người là số nguyên dương, trong sức chứa khả dụng, và danh sách ghế không trùng nhau.
- Ghế đơn tính 1 người; ghế đôi cần chốt tính 2 người hay quy tắc khác. Source đã có giá vé đôi nên không thể mặc định số phần tử ghế luôn bằng số người.
- Nếu ghế đôi tính 2 người: 4 người có thể chọn 4 ghế đơn, 2 ghế đôi hoặc 1 ghế đôi + 2 ghế đơn.
- Giao diện không cho chọn vượt số chỗ; chỉ tiếp tục khi đủ. Backend tính lại bằng dữ liệu ghế thật, không tin số chỗ/giá gửi từ trình duyệt.
- Đổi số người phải kiểm tra lại lựa chọn ghế. Ghế bị người khác giữ/mua trong lúc chọn phải trả thông báo và yêu cầu chọn lại.
- Áp dụng cùng quy tắc cho khách đăng nhập, khách vãng lai và bán tại quầy.

### 2.3. Phân quyền chi nhánh đã có nền tảng

Các controller bán vé, thu ngân, soát vé, dịch vụ, kỹ thuật, quản lý nhân viên và phân ca đã có điều kiện phạm vi chi nhánh ở nhiều điểm. Test hiện có xác nhận một số trường hợp quản lý nhân viên, dịch vụ và kỹ thuật không truy cập chi nhánh khác.

Điểm phải thống nhất: `CheckStaffRole` cho admin đi qua mọi nhóm vai trò; nhiều controller cho admin bỏ qua giới hạn chi nhánh, nhưng một số luồng vẫn yêu cầu chi nhánh. Đây là quyền đặc biệt đang tồn tại, chưa tự kết luận là lỗi khi chưa chốt admin/chủ có được quản lý toàn hệ thống hay không.

Tiêu chí hoàn thành:

- Nhân viên/quản lý chi nhánh A không đọc hoặc sửa dữ liệu B bằng cách đổi URL, ID, bộ lọc hay gửi request trực tiếp.
- Kiểm tra cả danh sách, chi tiết, tạo, cập nhật, hủy, xác nhận, in vé và thống kê.
- Tài khoản chưa gán chi nhánh bị chặn các chức năng cần chi nhánh.
- Backend lấy chi nhánh từ tài khoản; không dùng `chi_nhanh_id` gửi lên để mở rộng quyền.
- Nếu có điều chuyển nhân viên, số liệu lịch sử vẫn gắn đúng nơi phát sinh giao dịch.

### 2.4. QR cần thống nhất loại mã và phạm vi xác nhận

Căn cứ: `resources/js/cashier-qr.js`, `Staff/SoatVeController.php`, `Staff/ThuNganController.php`, các view vé và email.

- Scanner hiện nhận chuỗi mã chữ/số/dấu gạch ngang, chuyển sang chữ hoa rồi tra cứu. Không hỗ trợ QR chứa URL hoặc nội dung thanh toán tùy ý.
- QR tại quầy trước thanh toán chứa mã đơn. Soát vé cố ý từ chối mã đơn tại quầy và yêu cầu QR từng vé do thu ngân in.
- QR email online chứa mã đơn; soát vé online có thể xác nhận nhiều vé hợp lệ trong đơn.
- `dat_ve/chi_tiet_ve.blade.php` lại ưu tiên `ma_dat_ve` khi phát QR và hướng dẫn đưa cho nhân viên soát vé. Nếu vé tại quầy có liên kết tài khoản xuất hiện ở màn hình này, QR mã đơn sẽ bị controller soát vé từ chối. Cần đồng bộ mã hiển thị theo nguồn đặt.
- QR online theo đơn có thể đánh dấu nhiều vé cùng lúc: cần làm rõ nhóm khách vào cùng nhau hay phải hỗ trợ từng người vào riêng.
- Đã có kiểm tra vé thanh toán, vé hủy, quét lại, chi nhánh và khung giờ; xác nhận cập nhật có điều kiện để hạn chế quét trùng. Chưa có đủ feature test cho toàn bộ luồng QR.
- Chưa xác nhận nguyên nhân lỗi camera. Code đã kiểm tra hỗ trợ `getUserMedia` và có thông báo HTTPS/localhost; phải thử trên địa chỉ truy cập thực tế và thiết bị thực tế trước khi kết luận.

Bộ tình huống cần thử: mã vé đúng, mã đơn đúng, mã sai, vé chưa trả tiền, vé hủy, sai chi nhánh, chưa đến giờ, quá giờ, quét hai lần, hai nhân viên quét cùng lúc, từ chối quyền camera, đổi trang/tắt camera; thử cả QR in giấy, QR màn hình và QR email.

### 2.5. Ưu đãi theo hạng: mở rộng từ phần đã có

`HangKhachHang` xác định hạng theo chi tiêu. `GiamGiaService` có ưu đãi đơn đầu tháng theo hạng và cộng với voucher chung. Hàm tính voucher hiện không nhận khách hàng/hạng nên chưa giới hạn đối tượng theo yêu cầu mới.

Đề xuất nghiệp vụ:

- Khách đăng nhập được nhận diện hạng; tại quầy tra cứu khách trước khi tính ưu đãi.
- Hiển thị tên hạng, quyền lợi, điều kiện và số tiền được giảm; tự áp dụng chính sách đủ điều kiện.
- Chính sách có thời gian hiệu lực, mức giảm, trần giảm, phạm vi vé/combo và giới hạn lượt dùng. Không tự đặt tỷ lệ giảm cụ thể khi chưa chốt.
- Bỏ voucher chung khỏi luồng chính; nếu còn chiến dịch thì ràng buộc đối tượng nhận, không chỉ kiểm tra chuỗi mã.
- Chốt có cộng dồn nhiều ưu đãi hay chọn mức tốt nhất. Không giữ cách cộng voucher + đầu tháng một cách mặc định.
- Ghi lại hạng/chính sách/mức giảm tại thời điểm giao dịch; thay chính sách không đổi hóa đơn cũ.
- Kiểm tra đồng thời nhiều đơn để tránh hưởng ưu đãi đầu tháng nhiều lần. Hiện điều kiện đầu tháng dựa trên `created_at` của vé đã thanh toán; cần thống nhất dùng thời điểm thanh toán thành công, nhất là đơn tạo cuối tháng trả tiền đầu tháng sau.

## 3. Luồng đặt bao phòng đề xuất

Đây là đề xuất để triển khai, chưa phải chức năng hiện có:

1. Cá nhân/tổ chức gửi yêu cầu: chi nhánh, ngày/giờ, số người, phim hoặc nhu cầu sự kiện, thông tin liên hệ, dịch vụ bổ sung.
2. Quản lý đúng chi nhánh kiểm tra sức chứa, lịch chiếu, bảo trì và thời gian chuẩn bị/dọn phòng; gửi báo giá.
3. Khách đồng ý → giữ phòng có hạn → thanh toán cọc/toàn bộ theo chính sách.
4. Xác nhận đặt phòng độc quyền. Trong thời gian giữ còn hiệu lực/đã xác nhận, chặn tạo suất thường và đặt bao phòng khác trùng lịch.
5. Phục vụ → đối soát phần còn lại → hoàn tất, lưu lịch sử.
6. Hết hạn/từ chối/hủy phải giải phóng lịch theo điều kiện; ghi lý do và khoản hoàn nếu có.

Nên mô hình hóa trạng thái yêu cầu, giữ phòng và thanh toán rõ ràng. Không làm bằng cách tạo nhiều vé lẻ rồi tự chọn toàn bộ ghế, vì còn báo giá, cọc, lịch độc quyền và dịch vụ riêng.

## 4. Kết quả chạy kiểm tra

Lệnh: `php artisan test`, database test SQLite trong bộ nhớ theo `phpunit.xml`.

- 46 test đạt, 2 test thất bại, 125 assertions.
- Hai test thất bại nằm ở `tests/Feature/StaffKyThuatTest.php`: `test_technician_creates_report_and_redirects_to_list` và `test_status_updates_record_handler_and_reopen_room_when_all_issues_done`.
- Test thứ nhất kỳ vọng báo lỗi làm phòng bảo trì ngay. Test thứ hai gửi `dang_xu_ly` từ kỹ thuật viên và kỳ vọng tự mở phòng sau khi sửa.
- Code hiện gửi báo lỗi chờ quản lý xác nhận; kỹ thuật viên chỉ báo `da_sua` khi đang xử lý và chờ quản lý mở lại phòng. Test đang không đồng bộ quy trình này; cần xác nhận giữ quy trình quản lý duyệt rồi cập nhật test và bổ sung kiểm tra quản lý.
- Bộ test đạt không có nghĩa toàn bộ yêu cầu mới đã đạt: còn thiếu test số người, bao phòng, bảo toàn lịch sử, ưu đãi theo đối tượng và QR xuyên suốt.

## 5. Thứ tự triển khai

1. Bảo toàn lịch sử và kiểm tra quyền theo vai trò/chi nhánh.
2. Hoàn thiện số người → ghế → giữ chỗ → giá → thanh toán → QR, đồng bộ web và quầy.
3. Chuyển ưu đãi sang chính sách theo hạng, kiểm tra lúc tính tiền và xác nhận thanh toán.
4. Thêm luồng bao phòng trên nền kiểm tra lịch/phân quyền đã ổn định.
5. Chỉnh giao diện sau khi các luồng và trạng thái rõ ràng.
6. Làm app điện thoại dùng chung nghiệp vụ/backend; xác định API, đăng nhập, giữ ghế, thanh toán và nhận vé trước khi dựng màn hình. Chưa chọn công nghệ mobile trong đợt rà soát này.

Các quyết định cần chốt khi bắt đầu từng phần: quy tắc ghế đôi; phạm vi admin/chủ; chính sách ưu đãi/cộng dồn; cọc/hủy/hoàn bao phòng; QR theo nhóm hay từng người; phạm vi app khách hàng hay cả nhân viên. Không cần chờ các quyết định này để bắt đầu sửa các đường xóa lịch sử đã xác định.
