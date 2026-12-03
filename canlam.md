# Rà soát chức năng nhân viên rạp

**Nên chỉnh Thu ngân đầu tiên.** Vai trò này đang xử lý nhiều việc nhất tại quầy: quét phiếu, thu tiền vé, thu cọc hoặc tất toán bao phòng, hoàn tiền, in vé và chốt ca. Các chức năng đã có, nhưng một nhân viên mới phải biết vào đúng màn hình trước khi xử lý. Gom các việc theo thao tác thực tế sẽ giúp giảm nhầm đơn và giảm thời gian khách chờ.

Mình đã rà **8 vai trò** qua mã nguồn, các màn hình Blade và định tuyến. Phần kiểm tra trực tiếp trên Chrome dừng vì công cụ không xác định được URL đang mở. Đánh giá giao diện dưới đây dựa trên cấu trúc màn hình, nhãn, thao tác và CSS hiện tại. Chưa đo được thao tác thực tế trên điện thoại, máy quét và máy in.

## 1. Năm vai trò vận hành tại rạp

| Vai trò | Đã có | Nên gộp, ẩn hoặc bỏ | Nên bổ sung |
|---|---|---|---|
| **Thu ngân** | Quét QR phiếu hoặc nhập mã đơn, xác nhận thu tiền, in vé QR, hủy đơn chưa thu, hoàn vé tại quầy, xử lý phiếu hoàn, thu tiền bao phòng và gửi chốt ca. | Đưa các trạng thái như **Tất cả**, **Đã xử lý**, **Đã hoàn** vào bộ lọc hoặc lịch sử. Ẩn cột **Chi nhánh** ở bảng mặc định vì màn hình đã giới hạn theo rạp. | **Một ô quét hoặc nhập mã** nhận phiếu vé và mã đơn bao phòng, rồi mở đúng việc cần xử lý. Hiện rõ **đã thu, còn phải thu, đã hoàn** và phương thức thanh toán. Với hoàn qua cổng, hiển thị rõ tình trạng xác minh giao dịch trước khi đóng phiếu. |
| **Bán vé** | Xem suất và ghế, chọn ghế, thêm combo, tra cứu khách, áp dụng ưu đãi, tạo phiếu chuyển thu ngân, xem và hủy đơn còn đủ điều kiện. | Đưa số liệu cá nhân ra khỏi màn hình bán chính. Giữ **Đơn đã tạo** để tra cứu, nhưng đặt ngay cạnh luồng bán thay vì để nhân viên rời màn hình chỉ để kiểm tra đơn vừa tạo. | **Gợi ý ghế liền nhau**, lọc **suất sắp chiếu còn ghế**, hiện rõ thời gian giữ ghế và trạng thái phiếu sau khi chuyển thu ngân. |
| **Soát vé** | Quét camera, dùng máy quét USB hoặc nhập mã, soát vé lẻ, xác nhận vé còn hợp lệ theo đơn online, quét QR bao phòng, chặn quét trùng và lọc lịch sử. | Đưa bộ lọc ngày, nguồn vé và lịch sử xuống dưới khu vực quét. Đổi mặc định danh sách sang **Tất cả nguồn**, vì hiện tại danh sách mở ở **Tại quầy** dù quầy cũng tiếp khách online. | **Chế độ quét liên tục** với kết quả lớn, hiển thị rõ phòng, ghế hoặc số khách của đoàn. Nếu QR bị từ chối, cho nhân viên biết bước tiếp theo như chờ đúng giờ, sang đúng phòng hoặc liên hệ thu ngân. |
| **Dịch vụ / bắp nước** | Xem combo đã thanh toán, lọc theo trạng thái, tra cứu bằng mã đơn, mã vé, email hoặc số điện thoại, xác nhận giao từng dòng combo. | Gộp ô tra cứu và danh sách **Chờ giao** trên cùng trang. Sửa nhãn trợ năng đang lặp chữ **mã đơn** và giảm thông tin khách ở danh sách mặc định. | Quét QR để mở combo của đơn, **giao các món đã chọn trong một lần**, sắp việc theo giờ chiếu gần nhất. Thêm trạng thái **Đang chuẩn bị** hoặc **Thiếu món** nếu quầy cần theo dõi bàn giao. |
| **Kỹ thuật** | Báo lỗi theo phòng hoặc ghế, chọn mức độ, lọc sự cố, ghi nhận đã sửa và báo quản lý. Quản lý xác nhận tạm dừng hoặc mở lại phòng. | Đưa bảng thống kê xuống dưới hàng đợi việc. Rút gọn danh sách mặc định thành **cần xử lý** và **cần quản lý xác nhận**. | Luồng **Nhận sửa → Đang sửa → Chờ kiểm tra**, kèm người phụ trách và ghi chú kết quả. Hiện **suất chiếu và đơn bao phòng sắp bị ảnh hưởng** ngay trong chi tiết sự cố. |

## 2. Ba vai trò quản lý và quản trị

| Vai trò | Đã có | Nên gộp, ẩn hoặc bỏ | Nên bổ sung |
|---|---|---|---|
| **Quản lý chi nhánh** | Tổng quan rạp, nhân sự, phân ca, duyệt nghỉ hoặc đổi ca, gửi thông báo, nhật ký, tạo và sao chép suất chiếu, sao chép ca, xử lý sự cố, duyệt và đối soát bao phòng, xác nhận chốt ca, báo cáo. | Gom các lối vào **Lịch tuần**, **Danh sách theo ngày** và **Phân ca** trong **Nhân sự & ca làm**. Giữ nhật ký ở trang chi tiết hoặc mục tra cứu. | Một bảng **Việc cần xử lý hôm nay** có số lượng và đường dẫn thẳng tới đơn bao phòng mới, giao dịch cần đối soát, phiếu chốt ca chờ duyệt và sự cố ảnh hưởng suất sắp chiếu. |
| **Chủ** | Xem báo cáo toàn hệ thống, doanh thu theo chi nhánh, theo phim và theo thời gian. | Đưa bảng số liệu dài xuống dưới các chỉ số chính. | So sánh chi nhánh theo cùng kỳ, xem tỷ lệ lấp đầy và báo cáo thu, hoàn, công nợ bao phòng theo từng rạp. |
| **Admin** | Quản trị tài khoản, chi nhánh, phòng, suất, phim, thể loại, đánh giá, combo, hạng khách, mã giảm giá, vé và thống kê. | Đổi trang vào mặc định từ **Quản lý thẻ** sang **Tổng quan hệ thống**. Gom phim, thẻ và đánh giá vào một nhóm menu. | Trang **Nhật ký thay đổi toàn hệ thống** cho việc sửa quyền, đổi cấu hình chi nhánh, sửa lịch và hủy vé đặc cách. |

## Giao diện đã dễ tiếp cận chưa?

**Đã có nền tảng tốt, nhưng chưa đồng đều giữa các vai trò.** Menu đã tách theo quyền. Thu ngân và soát vé có cả quét lẫn nhập mã. Mã giao diện có hỗ trợ bố cục màn hình nhỏ, viền focus bàn phím và thông báo kết quả quét cho trình đọc màn hình. Điểm cần cải thiện là làm nổi bật **việc nhân viên cần làm ngay**, giảm số màn hình phải mở và dùng tên nhất quán cho trạng thái đơn.

- **Thu ngân và Dịch vụ:** Cùng một nhu cầu tra cứu hiện có nhiều lối vào. Nên có một ô tra cứu chính, sau đó hiện đúng hành động theo kết quả.
- **Soát vé:** Khu vực quét đã đặt ở đầu trang. Nên ưu tiên kết quả quét và nút quét tiếp, đặc biệt khi đứng cửa dùng điện thoại.
- **Bán vé và Kỹ thuật:** Nên cho thấy ngay **suất còn ghế** hoặc **sự cố cần xử lý**, rồi mới đến bộ lọc và thống kê.
- **Dùng chung cho mọi vai trò:** Giữ **Ca của tôi** và **Thông báo** ở vị trí nhất quán. Khi nhân viên chưa vào ca, đưa nút **Bắt đầu ca** ngay chỗ thao tác đang bị khóa để họ biết cách tiếp tục.

**Thứ tự đề xuất** là **Thu ngân → Soát vé → Bán vé → Dịch vụ → Kỹ thuật**, rồi cập nhật dashboard Quản lý, Chủ và Admin. Đợt đầu cho Thu ngân nên tập trung vào ba việc có thể demo trọn vẹn ở RIO: **quét một chỗ cho cả phiếu vé và đơn bao phòng**, **hiện rõ khoản phải thu**, và **đưa hoàn tiền, chốt ca vào các mục riêng dễ tìm**.

## Theo dõi triển khai

1. **Thu ngân** — tra cứu chung, QR riêng để thanh toán tại quầy, số tiền đã thu/còn phải thu/đã hoàn, chứng từ hoàn qua cổng.
2. **Soát vé** — tất cả nguồn mặc định, kết quả quét lớn và nhập tiếp bằng bàn phím.
3. **Bán vé** — lọc suất còn ghế, gợi ý ghế thường liền nhau, hạn thanh toán trên phiếu theo giờ bắt đầu suất.
4. **Dịch vụ** — quét hoặc tra mã cạnh hàng đợi, giao nhiều dòng trong một lần, theo dõi món đang chuẩn bị hoặc còn thiếu và ưu tiên suất gần.
5. **Kỹ thuật** — nhận sửa, ghi kết quả, quản lý xem kết quả và lịch có thể bị ảnh hưởng.
6. **Quản lý chi nhánh** — việc chờ xử lý có số lượng và liên kết trực tiếp.
7. **Chủ** — so sánh tỷ lệ lấp đầy, thu, hoàn và công nợ theo chi nhánh.
8. **Admin** — vào báo cáo sau đăng nhập, nhóm quản lý nội dung và nhật ký tác vụ quản trị.

Đã áp dụng migration cục bộ. Toàn bộ 220 kiểm thử PHP và 8 kiểm thử JavaScript đều đạt. Camera, máy quét và máy in vật lý vẫn cần kiểm tra tại quầy. Phiếu hoàn qua cổng lưu chứng từ của khoản đã hoàn, còn giao dịch chuyển tiền được thực hiện bên ngoài CineViet.
