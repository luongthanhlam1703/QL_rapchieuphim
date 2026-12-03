# Rà soát Nhân viên dịch vụ — 08/11/2026

Cập nhật sau rà soát: đã bổ sung tên nhận đồ, tra mã đơn/gom combo, tự cập nhật hàng chờ và in phiếu chuẩn bị. Xem [báo cáo luồng mới](RA_SOAT_LUONG_BAN_VE_THU_NGAN_DICH_VU_2026-11-08.md). Bảng dưới ghi lại trạng thái tại thời điểm rà soát ban đầu.

Phạm vi: `/staff/dich-vu` và `/staff/dich-vu/tra-cuu`; dựa trên mã nguồn hiện có. Phần đối soát Thu ngân để làm sau. Không tự triển khai các nghiệp vụ đề xuất dưới đây.

## Đã đồng bộ giao diện
- Dùng chung khung Bán vé/Thu ngân: sidebar, topbar, tài khoản, sáng/tối, menu hẹp, ca làm và thông báo dạng hộp thoại.
- Tách CSS theo `.service-shell` trong `public/css/service.css`, dùng token màu hiện có; thống kê theo ngày, bộ lọc, bảng cuộn ngang, phân trang và trạng thái giao thống nhất.
- Chuẩn hóa tiếng Việt, nhãn nhập liệu và xác nhận giao. Hiển thị số dòng phù hợp, trạng thái và thời gian đã giao.
- Danh sách/tra cứu/lọc/phân trang/xác nhận giao cập nhật vùng nội dung bằng script điều hướng dùng chung; không tải lại sidebar/topbar. Giữ xác nhận trước khi giao và CSRF/PATCH hiện có.
- Không đổi quyền, controller dịch vụ, phương thức tính thống kê hoặc dữ liệu demo.

## Chức năng đang có
| Chức năng | Thực tế |
|---|---|
| Danh sách combo | Chỉ combo gắn vé đã thanh toán, giới hạn theo chi nhánh của nhân viên |
| Lọc | Chưa giao / Đã giao / Tất cả, tìm theo vé, phim, combo, email/SĐT |
| Tra cứu | Mã vé chính xác hoặc email/SĐT, chỉ lấy một vé phù hợp mới nhất có combo |
| Giao hàng | Xác nhận theo từng dòng combo, giao toàn bộ số lượng của dòng; lưu người giao và thời gian |
| Chống giao lặp | Cập nhật có điều kiện `da_giao=false`; lần giao sau bị từ chối |
| Thống kê cá nhân | Phần đã giao, số dòng combo, giá trị đã giao theo ngày; đây không phải doanh thu thu tiền của nhân viên dịch vụ |
| Công việc cá nhân | Ca làm, yêu cầu nghỉ/đổi ca và thông báo qua chức năng dùng chung |

## Thiếu và nên bổ sung
| Ưu tiên | Đề xuất | Lý do / phạm vi |
|---|---|---|
| P1 | Tra cứu theo mã đơn và hiển thị toàn bộ vé/combo trong đơn | Hiện tìm email/SĐT lấy `latest()->first()`, có thể bỏ sót vé cùng khách. Cần trả danh sách để chọn rõ đơn; QR phiếu bán vé chứa mã đơn, chưa dùng trực tiếp tại trang dịch vụ được. |
| P1 | Camera QR tra vé/đơn | Trang dịch vụ hiện nhập tay, chưa có vùng camera; cần phân biệt QR mã đơn và QR mã vé, giữ giới hạn chi nhánh. |
| P1 | Chờ chuẩn bị → Đang chuẩn bị → Sẵn sàng → Đã giao | Hiện chỉ boolean đã/chưa giao; chưa có người nhận chuẩn bị hoặc thời điểm nhận. Không thể theo dõi hàng đợi chuẩn bị. |
| P1 | Hàng đợi theo thời gian và cập nhật dữ liệu tự động | Danh sách dùng `latest()` (mới trước), chưa tự cập nhật khi đơn vừa thanh toán. Nên ưu tiên đơn chờ lâu, hiện giờ thanh toán/thời gian chờ. |
| P2 | Báo hết món/thiếu hàng và nhờ Quản lý xử lý | Combo chỉ có `con_ban` trong danh mục Admin; chưa có tồn theo chi nhánh hoặc luồng nhân viên báo hết món. Nhân viên không tự sửa giá/danh mục. |
| P2 | Giao một phần / giao phần còn lại | Hiện một lần đánh dấu giao cả dòng; cần số lượng đã giao, còn lại và lịch sử mỗi lượt để tránh giao thừa. |
| P2 | Báo sự cố dịch vụ / yêu cầu xử lý đơn | Thiếu món, đồ lỗi, khách chưa nhận, giao nhầm cần lý do và người xử lý; không tự cho nhân viên hoàn tiền/hủy đơn đã thanh toán. |
| P2 | Lịch sử giao theo ca/người, điều chỉnh có phê duyệt | Hiện có người/thời gian giao, nhưng chưa có màn hình lịch sử thao tác hoặc quy trình sửa nhầm có log và Quản lý duyệt. |
| P3 | Bàn giao cuối ca và tồn thực tế | Chỉ nên thêm khi mô hình tồn kho đã có; không suy ra tồn kho từ tổng giá trị combo. |

## Lộ trình phù hợp đồ án
1. Mã đơn + QR + danh sách đầy đủ combo theo đơn.
2. Trạng thái chuẩn bị + người nhận + hàng đợi tự cập nhật.
3. Báo hết món/sự cố và lịch sử giao; bổ sung tồn kho/bàn giao sau nếu yêu cầu đồ án cần.

Không cần thêm nhiều biểu đồ doanh thu: nên ưu tiên số đơn chờ, số phần cần chuẩn bị, đơn chờ lâu nhất, số đã giao trong ca, số sự cố còn mở. Chưa có dữ liệu trạng thái/ca tương ứng thì không hiển thị số liệu giả.

## Kiểm tra và giới hạn
- 165 PHP test qua (1409 assertions), gồm cách ly chi nhánh/role, chặn combo chưa trả tiền và giao trùng.
- 4 JavaScript test qua, gồm tra cứu và xác nhận giao cập nhật vùng nội dung; CSS parse và kiểm tra cú pháp JS qua.
- Chưa kiểm tra trực quan browser sáng/tối, điện thoại hoặc camera thật trong lần này; chưa tạo/giao thêm đơn demo.
