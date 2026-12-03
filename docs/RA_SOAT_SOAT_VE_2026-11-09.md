# Soát vé tại cửa rạp — 09/11/2026

## Luồng sử dụng
1. Bán vé tạo đơn, Thu ngân xác nhận và xuất QR từng vé/ghế.
2. Nhân viên Soát vé mở /staff/soat-ve; mặc định ngày chiếu hôm nay, nguồn Thu ngân/tại quầy. Chọn suất chiếu tại cửa để tránh nhận nhầm suất.
3. Bật camera (cấp quyền khi trình duyệt hỏi), đưa QR vé vào khung; hoặc máy quét USB nhập mã rồi Enter. Không dùng QR mã đơn trên phiếu Bán vé.
4. POST /staff/soat-ve/quet kiểm tra server: chi nhánh, thanh toán, chưa sử dụng, suất đã chọn nếu có, chi nhánh/phòng đang hoạt động và thời gian vào hợp lệ.
5. Vé hợp lệ tự cập nhật da_soat_ve, soat_luc, soat_boi/soat_boi_id; hiện tên khách/phim/phòng/ghế/giờ vào. Mỗi QR chỉ ghi nhận một vé, không quét hàng loạt cả đơn.
6. Vé đã vào không dùng lại. Cập nhật DB có điều kiện và khóa bản ghi trong transaction, không ghi đè giờ/người đã soát. Camera giữ mở; chống đọc lặp liên tục khi vẫn giữ cùng QR trước camera.
7. Sau kết quả, cập nhật vùng danh sách/thống kê; tab, phân trang và bộ lọc dùng fetch; định kỳ 10 giây cập nhật dữ liệu. Không thay vùng camera hoặc tải lại sidebar/topbar.

## Dữ liệu và thống kê
- Mặc định vé đã thanh toán có nguon_dat=truc_tiep. Có thể chọn Online/Tất cả; vé chưa trả tiền hoặc hủy không vào tập vé đã bán đang thống kê.
- Ba số dùng chung một tập dữ liệu theo ngày chiếu, chi nhánh, suất và nguồn: Tổng vé đã bán = Chưa vào + Đã vào. Không dùng ngày soát khác ngày chiếu để đếm riêng một vế; thống nhất cả suất qua đêm.
- Tab Chưa vào / Đã vào / Tất cả, tên khách, mã vé/mã đơn, phim/suất, phòng/ghế, nguồn, giờ vào và nhân viên soát. Tìm tên/mã vé/mã đơn chỉ lọc danh sách, không đổi tổng thống kê của phạm vi chọn.
- Ngày/nguồn dùng để xem dữ liệu. Quyền vào thực tế dựa giờ server và suất gắn trên vé; không dựa ngày đang xem. Nếu đã chọn suất tại cửa, QR thuộc suất khác bị chặn.
- Giữ quy tắc thời gian hiện có: được vào từ 60 phút trước giờ chiếu đến hết suất; phòng/chi nhánh tạm ngưng bị chặn. Không thay đổi giờ hệ thống hoặc nới thời gian chỉ để test.
- Đơn demo tạo ngày 08/11 thuộc ngày chiếu 08/11: chọn đúng ngày để xem lịch sử. Không tự đổi các đơn đó sang ngày 09/11, không tạo/xóa thêm dữ liệu local trong lần này.

## Giao diện
- Dùng khung chung Bán vé/Thu ngân/Dịch vụ, sidebar/topbar, sáng/tối, menu hẹp, Ca làm và Thông báo dạng hộp thoại.
- CSS tách public/css/usher.css, scope usher-shell; vùng scanner, kết quả rõ trạng thái, thống kê và bảng cuộn ngang.
- Trang GET vẫn chỉ đọc dữ liệu. Ghi nhận vào rạp chỉ qua POST có CSRF và middleware vai trò/ca làm.
- Camera dùng resources/js/cashier-qr.js chung; chế độ Soát vé phát event riêng, giữ camera. Luồng camera Thu ngân vẫn dừng và tra cứu đơn như trước.
- Các endpoint xác nhận vé/đơn cũ vẫn tồn tại để tương thích. Trang mới dùng endpoint quét từng mã vé, không gọi endpoint xác nhận cả đơn online.

## Kiểm tra
- Toàn bộ PHP: 171 test qua, 1502 assertions. Test mới: tạo/thu tiền/quét một trong hai ghế; GET không ghi; lặp QR không đổi giờ; đồng nhất thống kê; mã đơn/không tồn tại/chưa trả tiền/hủy/sai suất/ngoài giờ/bảo trì/ngoài chi nhánh/ngoài ca bị chặn; bộ lọc ngày và số liệu qua đêm.
- JavaScript: 7 test qua; ba test Soát vé kiểm tra gửi một lần, chỉ cập nhật dữ liệu, hiện lỗi server và không tự gửi lại POST khi mất mạng. Các test điều hướng Thu ngân/Dịch vụ cũ vẫn qua.
- npm.cmd run build thành công. Node kiểm tra cú pháp, PostCSS và git diff --check qua.
- Chưa kiểm thử camera vật lý, máy quét USB thật hoặc giao diện Soát vé trực tiếp trên browser trong lần này. Cửa sổ browser hiện có đang ở Bán vé; không đổi phiên người dùng sang vai trò khác.

## Triển khai
- Không có migration mới cho bước này; dùng các cột soát vé đã có.
- Máy này đã build. Máy khác nhận ZIP chạy npm.cmd run build, php artisan view:clear rồi Ctrl+F5. Máy khác chưa có node_modules cần npm ci trước build.
- Có thể chạy test JS: node --test --test-isolation=none tests/js/usher.test.mjs tests/js/cashier-navigation.test.mjs.
- Gói thay đổi chứa toàn bộ thay đổi chưa commit so với HEAD, không có dữ liệu DB; không commit/push.
