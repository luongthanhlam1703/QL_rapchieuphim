yêu cầu các tên file được đặt kiểu tiếng việt để tôi có thể dễ tìm và học
giao diện trang chủ ưu tiên giống cgv/lottehttp://127.0.0.1:8000/admin/suat-chieu
---
name: do-an-tot-nghiep
description: "đề tài, chức năng đầy đủ 9 tác nhân (Khách hàng, Chủ, Admin, Quản lý, Thu ngân, Nhân viên bán vé, Nhân viên dịch vụ, Nhân viên soát vé, Kỹ thuật viên) và luồng quan hệ giữa các tác nhân"
---

```md

# I. Xác định đề tài

**Tên đề tài:** Xây dựng hệ thống quản lý rạp chiếu phim tại trung tâm Đà Nẵng

**Mô hình:** 1 chủ sở hữu - nhiều chi nhánh (giống CGV/Lotte), không theo hướng multi-tenant SaaS đa rạp độc lập.

**Tách biệt tài khoản:** Khách hàng (tự đăng ký, đăng nhập trang khách) và Nhân viên nội bộ - 8 vai trò (do Admin/Quản lý tạo tài khoản, chỉ đăng nhập trang quản lý) là 2 hệ thống tài khoản hoàn toàn riêng biệt, không dùng chung.

# II. Danh sách tác nhân (9 tác nhân, theo phân công của giáo viên)

Thứ tự phân cấp: Khách hàng (ngoài hệ thống) → Chủ (cao nhất tổ chức, chỉ xem) → Admin (quyền thao tác cao nhất hệ thống) → Quản lý (quản lý nhân viên 1 chi nhánh) → nhóm ngang cấp: Thu ngân, Nhân viên bán vé, Nhân viên dịch vụ, Nhân viên soát vé, Kỹ thuật viên.

# III. Chi tiết chức năng từng tác nhân

## 1. Khách hàng
### Quản lý tài khoản
- Đăng ký, đăng nhập / đăng xuất, quên mật khẩu, đổi mật khẩu, cập nhật thông tin cá nhân

### Xem và tìm kiếm phim
- Xem danh sách phim
- Xem chi tiết phim: nội dung, thể loại, thời lượng, diễn viên, đạo diễn, trailer...
- Tìm kiếm phim, lọc phim theo thể loại và trạng thái

### Xem rạp và suất chiếu
- Xem danh sách chi nhánh, xem thông tin chi nhánh
- Xem suất chiếu theo phim, chi nhánh, ngày
- Chọn chi nhánh, chọn suất chiếu

### Chọn ghế
- Hiển thị sơ đồ ghế theo phòng chiếu, chọn nhiều ghế
- Phân biệt ghế thường / VIP / đôi, hiển thị giá từng loại ghế
- Hiển thị trạng thái ghế: còn trống / đã đặt (2 trạng thái, KHÔNG có giữ ghế tạm thời)

### Đặt vé và thanh toán
- Chọn combo bắp nước (nếu có)
- Xác nhận phim, suất chiếu, ghế, combo
- Thanh toán trực tuyến qua cổng thanh toán
- Chống trùng ghế bằng transaction/lock tại thời điểm thanh toán trong DB
- Xác nhận đặt vé sau khi thanh toán thành công

### Quản lý vé
- Xem vé đã đặt, lịch sử đặt vé, mã vé/QR, chi tiết vé
- Hủy vé theo điều kiện quy định

### Đánh giá và bình luận phim
- Đánh giá bằng sao, viết bình luận
- Chỉ cho phép khi đã mua vé và suất chiếu đã kết thúc
- Sửa / xóa đánh giá của bản thân
- Xem điểm đánh giá trung bình và bình luận của người dùng khác

## 2. Chủ (read-only)
- Xem doanh thu toàn hệ thống và theo từng chi nhánh
- Xem số lượng nhân viên của từng chi nhánh
- Xem thông tin vé đã bán (số lượng, theo thời gian / chi nhánh)
- Xem nhân viên nào đang đi làm / đang off theo ngày
- Xem log hoạt động của nhân viên và khách hàng theo ngày
- Là nhà đầu tư, không trực tiếp thao tác nghiệp vụ, không biết sử dụng hệ thống sâu

## 3. Admin (toàn quyền)
- Toàn quyền, truy cập được mọi chức năng của các vai trò nội bộ khác
- Thêm / sửa / xóa tài khoản Quản lý và nhân viên, phân quyền
- Quản lý phim (thêm/sửa/xóa, thể loại, trạng thái đang chiếu/sắp chiếu)
- Quản lý chi nhánh (thêm/sửa/xóa, thông tin từng chi nhánh)
- Quản lý phòng chiếu và ghế (thêm/sửa/xóa phòng chiếu, sơ đồ ghế, loại ghế, giá ghế)
- Quản lý suất chiếu (thêm/sửa/xóa, chọn phim/chi nhánh/phòng chiếu, ngày giờ, kiểm tra trùng lịch)
  - Khi tạo suất chiếu: phải kiểm tra trạng thái phòng chiếu (hoạt động / đang bảo trì do Kỹ thuật viên đánh dấu) trước khi xếp lịch
- Quản lý đặt vé (xem/tìm kiếm/lọc đơn, trạng thái thanh toán, quản lý vé hủy)
- Quản lý đánh giá / bình luận (ẩn/xóa nội dung không phù hợp)
- Thống kê, báo cáo doanh thu toàn hệ thống (theo chi nhánh, phim, suất chiếu, thời gian)

## 4. Quản lý (quản lý nhân viên của 1 chi nhánh)
- Thêm / sửa / xóa tài khoản nhân viên trong chi nhánh mình quản lý
- Phân ca làm việc cho nhân viên
- Xem nhân viên nào đang off (không có ca) / đang đi làm
- Xem thống kê bán vé của Nhân viên bán vé
- Xem thống kê dịch vụ (bắp nước) của Nhân viên dịch vụ
- Xem thống kê tình trạng soát vé của Nhân viên soát vé
- Xem thống kê giao dịch của Thu ngân
- Nhận thông báo phòng chiếu có trục trặc từ Kỹ thuật viên → xác nhận tạm dừng phòng đó; nhận thông báo đã sửa xong → xác nhận mở lại phòng

## 5. Thu ngân
- (Trực tiếp) Nhận đơn hàng từ Nhân viên bán vé, xác nhận tổng tiền (vé + combo)
- Thu tiền mặt / quẹt thẻ tại quầy
- Xác nhận thanh toán thành công → hệ thống sinh vé + mã QR
- (Online) Tra soát lịch sử giao dịch khi có sự cố thanh toán (khách tự thanh toán qua cổng thanh toán, Thu ngân không can thiệp trừ khi có lỗi)

## 6. Nhân viên bán vé (chỉ hoạt động kênh trực tiếp)
- Tra cứu phim / suất chiếu theo yêu cầu khách tại quầy
- Hiển thị sơ đồ ghế, chọn ghế giúp khách (thường/VIP/đôi)
- Tạo đơn hàng (phim + suất chiếu + ghế)
- Chuyển yêu cầu combo (nếu có) sang Nhân viên dịch vụ
- Chuyển đơn hoàn chỉnh sang Thu ngân để thanh toán

## 7. Nhân viên dịch vụ (cả 2 kênh)
- Nhận đơn combo bắp nước từ Nhân viên bán vé (trực tiếp) hoặc từ đơn khách đặt online
- Xem danh sách order combo cần chuẩn bị theo suất chiếu / giờ
- Chuẩn bị đồ ăn / thức uống
- Xác nhận giao combo khi khách xuất trình mã vé / QR

## 8. Nhân viên soát vé (cả 2 kênh, không phân biệt nguồn vé)
- Quét mã QR vé tại cửa vào phòng chiếu
- Kiểm tra vé hợp lệ: đúng suất chiếu, đúng giờ, chưa từng được soát
- Cho khách vào nếu hợp lệ, đánh dấu vé đã soát (chặn dùng lại / chia sẻ vé)
- Từ chối và báo lý do nếu vé không hợp lệ (sai suất, đã soát, hết hạn)

## 9. Kỹ thuật viên
- Được phân công phụ trách một số phòng chiếu cụ thể trong chi nhánh (ví dụ: phụ trách cả 4/4 phòng)
- Kiểm tra tình trạng phòng chiếu (ghế, máy chiếu, âm thanh...) trong phạm vi phụ trách
- Khi phát hiện sự cố: đánh dấu phòng "có trục trặc" trong hệ thống, kèm ô ghi chú (note) mô tả cụ thể hư gì
- Sau khi sửa xong: đánh dấu phòng "đã sửa xong / hoạt động bình thường"

# IV. Luồng quan hệ giữa các tác nhân

## Luồng đặt vé - kênh trực tiếp (tại quầy)
Khách hàng → Nhân viên bán vé (chọn phim/suất chiếu/ghế giúp khách, tạo đơn)
→ (nếu có combo) Nhân viên dịch vụ (nhận yêu cầu combo)
→ Thu ngân (xác nhận tổng tiền, thu tiền, xác nhận thanh toán → sinh vé + QR)
→ Nhân viên dịch vụ (giao combo khi khách đưa mã vé, nếu có)
→ Nhân viên soát vé (quét QR tại cửa vào phòng chiếu, xác nhận hợp lệ, đánh dấu đã soát)

## Luồng đặt vé - kênh online
Khách hàng tự thao tác toàn bộ qua web: chọn phim/suất chiếu/ghế/combo → thanh toán qua cổng thanh toán (tự động, không qua Thu ngân trừ khi lỗi) → nhận vé + QR
→ (nếu có combo) Nhân viên dịch vụ chuẩn bị theo danh sách order online, giao khi khách đến quầy dịch vụ đưa mã QR
→ Nhân viên soát vé quét QR tại cửa vào (xử lý như vé trực tiếp, không phân biệt nguồn)

## Luồng quản lý phòng chiếu / sự cố kỹ thuật
Kỹ thuật viên phát hiện sự cố → đánh dấu phòng "có trục trặc" + ghi chú
→ Quản lý xem, xác nhận tạm dừng phòng (chặn xếp suất chiếu mới vào phòng)
→ Admin khi tạo suất chiếu phải kiểm tra trạng thái phòng trước khi xếp lịch
→ Kỹ thuật viên sửa xong → đánh dấu "đã sửa xong" → Quản lý xác nhận mở lại phòng

## Luồng quản lý nhân sự
Admin: thêm/sửa/xóa tài khoản Quản lý và nhân viên (toàn hệ thống)
Quản lý: thêm/sửa/xóa tài khoản nhân viên (giới hạn trong 1 chi nhánh), phân ca, theo dõi hiệu suất (Thu ngân, Nhân viên bán vé, Nhân viên dịch vụ, Nhân viên soát vé)
Chủ: chỉ xem báo cáo tổng hợp (doanh thu, nhân sự, log hoạt động) do Admin/Quản lý cung cấp dữ liệu, không thao tác chỉnh sửa

# V. Ghi chú thiết kế quan trọng
- Không có cơ chế giữ ghế tạm thời (temporary hold) — ghế chỉ có 2 trạng thái Trống/Đã đặt, chống trùng ghế xử lý bằng transaction/lock tại thời điểm thanh toán trong DB, để tránh bị lạm dụng (bot chọn-giữ-bỏ ghế phá suất chiếu)
- Tài khoản Khách hàng và tài khoản Nhân viên nội bộ (8 vai trò) tách biệt hoàn toàn: 2 trang đăng nhập riêng, 2 hệ thống phân quyền/token riêng
- Đề xuất DB: 1 bảng `users` (khách hàng) + 1 bảng `staff`/`employees` dùng chung cho 8 vai trò nội bộ với cột `role` phân biệt, thay vì tách 8 bảng riêng
```
