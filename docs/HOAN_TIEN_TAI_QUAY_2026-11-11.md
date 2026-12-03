# Hoàn tiền vé mua trực tiếp tại quầy — 11/11/2026

## Cách dùng
1. Thu ngân mở tab Đã thanh toán / hủy hoặc Tất cả đơn đã tạo. Có tab Đã hoàn tại quầy riêng, giữ cả lịch sử đã thu.
2. Quét QR vé đã xuất trước đó hoặc nhập mã vé/mã đơn ở phần tra cứu. Cả vé đã hoàn cũng tra được lịch sử, không tự hoàn khi quét.
3. Mở Xem đơn/Hoàn vé, chọn các vé cần hoàn trong cùng đơn. Màn hình hiển thị số tiền từng vé, tổng chọn và lý do không đủ điều kiện.
4. Nhập lý do; sau khi trả tiền mặt cho khách, tích xác nhận Đã trả đủ tiền và bấm Xác nhận hoàn tiền. Hộp xác nhận nêu rõ vé bị hủy/không hoàn lần hai.
5. Hệ thống ghi phiếu HTQ riêng, người trả tiền, thời gian, lý do và từng vé/số tiền; hiển thị ngay lịch sử trong trang đơn. QR đã hoàn bị chặn ở cửa rạp. Các vé còn lại vẫn in lại và dùng được.

## Chính sách áp dụng trong bản này
- Chỉ vé trực tiếp đã được Thu ngân ghi nhận thu tiền (có thu_luc); chỉ trước giờ chiếu, chưa soát/vào rạp, combo gắn vé chưa giao. Nếu một vé có combo đã giao thì vé đó bị chặn; các ghế độc lập khác có thể hoàn nếu đủ điều kiện.
- Hoàn 100% tong_tien thực thu của vé được chọn, đã trừ giảm giá, gồm combo gắn trên vé chưa giao. Không lấy số tiền từ browser, không dùng giá niêm yết; không hoàn phần lẻ của một vé/combo.
- Không tự hoàn vé online tại đây; tab xem xét online vẫn giữ nguyên. Hủy đơn chưa thu tiền vẫn là thao tác khác, không sinh phiếu hoàn.
- Tiền mặt do Thu ngân trả thực tế; phần mềm ghi nhận, không gọi ngân hàng hoặc tự chuyển khoản. Không thêm bước duyệt Quản lý trong luồng được yêu cầu này.
- Nếu cần hoàn sau giờ chiếu, hoàn đồ đã nhận hoặc hoàn chuyển khoản, cần chính sách/luồng khác; bản này chặn thay vì tự suy đoán số tiền.

## Dữ liệu và đối chiếu
- Migration 2026_11_11_000001_create_counter_refunds tạo hoan_tien_tai_quay và hoan_tien_ve. Một vé chỉ có một dòng hoàn (unique ve_id); giữ lịch sử bằng FK restrict khi xóa vé/phiếu.
- Vé chuyển da_huy để không chiếm ghế/không vào rạp/không giao combo; giữ tong_tien và thời gian/người thu ban đầu. Không xóa vé và không đổi mã QR.
- Nhãn đơn thể hiện hoàn một phần/toàn bộ, kèm tổng tiền hoàn; chi tiết có từng phiếu, thời gian/người/lý do.
- Thống kê cá nhân giữ tổng đã thu ban đầu theo ngày thu, thêm tiền do chính Thu ngân hoàn theo ngày hoàn và thực thu ròng = đã thu - đã hoàn. Hoàn khác ngày/khác Thu ngân không ghi lại doanh thu quá khứ; ròng của người/ngày chỉ trả tiền có thể âm, được giữ để đối chiếu.
- Số đơn đã tạo/đã thu ở đầu trang là toàn bộ lịch sử quầy của chi nhánh; không lẫn với phần Thống kê của tôi theo ngày.
- Giảm chi tiêu/điểm theo tiền thực hoàn, không xuống âm; tính lại hạng từ tổng chi tiêu còn lại. Không ghi đè/đếm lại điểm các đơn khác.
- Ghi nhật ký thu_ngan.hoan_tien cho chi nhánh. Đồ chưa giao gắn vé hoàn sẽ biến mất khỏi hàng chờ; gửi thông báo Dịch vụ ngừng giao, đánh dấu thông báo chuẩn bị cũ đã đọc nếu đơn không còn combo trả tiền nào.

## Chống lặp và xung đột
- Khóa toàn bộ vé đơn theo ID, rồi khóa combo của các vé được chọn, kiểm tra lại trạng thái ngay trong transaction; hủy/phiếu/chi tiết/điểm/log/thông báo cùng commit hoặc rollback. Chọn cả vé không hợp lệ thì hoàn tác toàn bộ, không trả một phần âm thầm.
- Giao combo được đổi sang khóa vé rồi combo và kiểm tra thanh toán mới nhất. Soát vé đã khóa vé: nếu giao/soát thắng trước thì hoàn bị chặn; nếu hoàn thắng trước thì giao/soát bị chặn.
- Unique ve_id và trạng thái mới chặn request lặp; trang chỉ gửi một POST khi đang xử lý, không tự gửi lại khi mất kết nối. Quyền vai trò, ca làm, chi nhánh, cùng đơn và xác nhận trả tiền đều kiểm tra server.
- Chưa thử tải song song MySQL thực. Các thứ tự hoàn/giao/soát, rollback, lặp và trạng thái mới được kiểm tra bằng test; không khẳng định đã thử camera/máy in vật lý.

## Kết quả kiểm tra
- 184 PHP test qua, 1615 assertions. 10 ca mới trong CounterRefundTest: hoàn một phần, đủ đơn/lặp, chưa trả tiền/hủy/online/vào rạp/đến giờ, combo đã giao, sai đơn/chi nhánh/vai trò/ca, thiếu lý do/xác nhận, gross/hoàn/ròng, rollback notification, giảm giá/khác người hoàn và hoàn khác ngày.
- 8 JavaScript test qua, gồm submit hoàn chỉ gửi một lần và cập nhật vùng chi tiết. CSS parse/JS syntax/git diff --check qua.
- HTTP/CSRF thật local: tạo đơn demo mới CV000039 / vé #39–40 cho suất #3882. Thu tiền 225.000 đ; hoàn #39 (135.000 đ gồm combo chưa giao), giữ #40 (90.000 đ). Phiếu HTQ-WUCRBGTUNPX8.
- Hoàn lặp bị từ chối, QR #39 không vào được rạp, combo #39 không giao được; in lại chỉ còn #40, lịch sử và tab Đã hoàn hiển thị đúng. #40 chưa quét vào rạp trong lượt này vì chưa đến cửa sổ soát suất 13:57.
- Các bản ghi vé có trước lượt test giữ nguyên. Bốn phiên HTTP demo được đăng xuất; không đổi phiên browser của người dùng, không trả/chuyển tiền thật. Kết quả riêng storage/app/private/test-backups/refund-verification-20261111.json không vào Git/ZIP.

## Triển khai
- Migration đã chạy trên máy này, batch 46. Máy khác chạy php artisan migrate, php artisan view:clear rồi Ctrl+F5.
- Riêng bước này chỉ PHP/view/public JS/CSS, không cần build mới. Gói ZIP tích lũy trước đó vẫn có thay đổi camera resources/js nên máy khác cần npm.cmd run build.
- Không gửi refund cho đơn online, không hoàn/sửa dữ liệu lịch sử tự động. Không xóa file, không git add/commit/push.
