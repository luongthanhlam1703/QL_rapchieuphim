# Báo cáo test luồng mua trực tiếp tại quầy — 09/11/2026

Cập nhật sau audit: **hai lỗi P1 đã được sửa và kiểm tra lại**. Reproducer cũ hiện qua với expected=90000, actual=90000; CV000035 có combo nhận đúng 1 thông báo, xác nhận lại không gửi trùng. Xem [báo cáo sửa lỗi](SUA_LOI_THANH_TOAN_THONG_BAO_DICH_VU_2026-11-09.md). Nội dung bên dưới ghi lại bằng chứng trước khi sửa.

## Kết luận
Luồng Bán vé → Thu ngân → Dịch vụ → Soát vé chạy được qua HTTP/CSRF thật trên MySQL local. Kết quả 39 điểm kiểm tra: **38 đạt, 1 chưa đạt** (thiếu thông báo Dịch vụ). Ngoài ra test chẩn đoán độc lập tái hiện **lỗi cộng trùng chi tiêu/tích điểm khi xác nhận thanh toán giữ trạng thái vé cũ**.

Đây là đợt kiểm thử và báo cáo, chưa sửa các lỗi phát hiện. Không nên hiểu bộ test mặc định xanh là đã bao phủ hai thiếu sót này.

## Môi trường và dữ liệu
- Chạy lúc 2026-11-09 11:56:12 trên local, chi nhánh RIO Hoà Khánh (1010).
- Tài khoản demo: Bán vé #78, Thu ngân #77, Dịch vụ #79, Soát vé #80. Đăng nhập thật, kiểm tra ngoài ca bị chặn, bắt đầu ca bằng API ghi nhận ca; đăng xuất bốn phiên riêng sau khi xong. Không đổi phiên browser của người dùng.
- Suất demo mới #3880, ngày 09/11/2026 lúc 12:30, tạo qua SuatChieuService có kiểm tra lịch/phim/phòng. Dùng giờ thực tế đang nằm trong cửa sổ soát vé 60 phút; không giả giờ hệ thống.
- Tạo ba ca fixture #25/26/27 cho ba tài khoản demo chưa có ca; Bán vé dùng ca #23 có sẵn và ghi nhận bắt đầu. Không sửa giờ ca có sẵn. Tạo fixture là chuẩn bị test qua model/service, không kiểm thử màn hình Quản lý phân ca/thêm suất trong đợt này.
- Không xóa đơn cũ. Đối chiếu toàn bộ bản ghi vé có trước lượt chạy: giữ nguyên. Các đơn mới có tiền tố tên E2E0911, không liên kết khách thật, không gọi cổng thanh toán.
- Kiểm tra HTTP và trạng thái DB; đọc được HTML có QR/mẫu phiếu, chưa in giấy hoặc đưa QR qua camera/máy quét vật lý, chưa kiểm thử trực quan timer trình duyệt.

## Các đơn để xem lại
| Đơn | Tên khách | Ghế | Tổng tiền | Trạng thái cuối lượt test |
|---|---|---|---|---|
| CV000029 | E2E0911 Minh combo | A1, A2 | 295.000 đ | Đã thanh toán, giao đủ combo, cả 2 vé đã vào |
| CV000031 | E2E0911 Lan không combo | A3 | 90.000 đ | Đã thanh toán, không combo, đã vào |
| CV000032 | E2E0911 An chờ thu | A4 | 135.000 đ | Chờ thu tiền, combo chưa vào Dịch vụ |
| CV000033 | E2E0911 Hà hủy | A5 | 115.000 đ | Đã hủy, chưa vào rạp |
| CV000034 | Khách tại quầy | A6 | 115.000 đ | Đã thanh toán, tên trống, combo chờ giao, chưa vào |

- Mở Thu ngân theo ID vé: 29 (đơn hai ghế), 31, 32, 33, 34; tra Dịch vụ bằng mã đơn. Soát vé chọn ngày 09/11 và suất #3880 để xem 3 vé đã vào và 1 vé đã thanh toán chưa vào. Vé chờ tiền/hủy không thuộc tổng vé đã bán hợp lệ.
- Tổng thu mới 500.000 đ = 295.000 + 90.000 + 115.000; đơn chờ 135.000 đ, đơn hủy 115.000 đ không tính vào tiền thu.
- Dữ liệu local không vào ZIP; chép mã nguồn sang máy khác không tự có các đơn trên. Kết quả gốc riêng: storage/app/private/test-backups/e2e-audit-20261109.json.

## Ma trận kiểm tra trực tiếp
| STT | Tình huống | Kết quả | Bằng chứng / ghi chú |
|---|---|---|---|
| 1 | Bán vé ngoài ca bị chặn | Đạt | HTTP 403 |
| 2 | Thu ngân ngoài ca bị chặn | Đạt | HTTP 403 |
| 3 | Dịch vụ ngoài ca bị chặn | Đạt | HTTP 403 |
| 4 | Soát vé ngoài ca bị chặn | Đạt | HTTP 403 |
| 5 | Bán vé tạo đơn hai ghế, cùng mã đơn và tên nhận đồ | Đạt | CV000029 |
| 6 | Phiếu bán vé có tên khách và QR mã đơn | Đạt |  |
| 7 | Combo chưa trả tiền không vào hàng đợi Dịch vụ | Đạt |  |
| 8 | Không giao combo khi chưa thanh toán | Đạt |  |
| 9 | Vé chưa trả tiền bị chặn tại cửa | Đạt |  |
| 10 | QR phiếu mã đơn không dùng để vào rạp | Đạt |  |
| 11 | Thu ngân xác nhận toàn bộ ghế, giữ tên khách | Đạt |  |
| 12 | Hiện đủ QR riêng từng ghế sau thanh toán | Đạt |  |
| 13 | Combo trả tiền xuất hiện trong dữ liệu hàng đợi | Đạt |  |
| 14 | Gửi thông báo riêng cho nhân viên Dịch vụ sau thu tiền | CHƯA ĐẠT | Notification delta=0; queue visible via polling only |
| 15 | Tra mã đơn đủ món và có mẫu phiếu chuẩn bị | Đạt |  |
| 16 | Giao combo lưu đúng người và thời gian | Đạt |  |
| 17 | Giao lặp không ghi đè lần giao đầu | Đạt |  |
| 18 | Quét sai suất đang chọn bị chặn | Đạt |  |
| 19 | QR vé hợp lệ tự ghi nhận đúng một ghế | Đạt | HTTP 200 |
| 20 | QR vé dùng lại bị chặn, giữ giờ soát đầu | Đạt |  |
| 21 | Vé ghế thứ hai vào độc lập | Đạt |  |
| 22 | Xác nhận lại tuần tự không đổi tổng tiền trên vé | Đạt |  |
| 23 | Danh sách Đã vào có đủ hai vé đã quét | Đạt |  |
| 24 | Đơn không combo không vào Dịch vụ, không sinh thông báo | Đạt |  |
| 25 | Vé không combo đã trả tiền vẫn vào rạp | Đạt |  |
| 26 | Đơn chờ thanh toán tiếp tục không vào Dịch vụ | Đạt |  |
| 27 | Đơn hủy không vào hàng đợi Dịch vụ | Đạt |  |
| 28 | Vé hủy không vào rạp | Đạt |  |
| 29 | Không nhập tên dùng Khách tại quầy | Đạt |  |
| 30 | Bán lại ghế đã chiếm bị từ chối (tuần tự) | Đạt |  |
| 31 | Tên khách trên 100 ký tự bị từ chối | Đạt |  |
| 32 | QR không tồn tại bị từ chối | Đạt |  |
| 33 | Soát vé chi nhánh khác bị chặn | Đạt |  |
| 34 | Thu tiền vé chi nhánh khác bị chặn | Đạt |  |
| 35 | Tất cả đơn có trước lượt test giữ nguyên | Đạt |  |
| 36 | Đăng xuất phiên Bán vé | Đạt |  |
| 37 | Đăng xuất phiên Thu ngân | Đạt |  |
| 38 | Đăng xuất phiên Dịch vụ | Đạt |  |
| 39 | Đăng xuất phiên Soát vé | Đạt |  |

## Điểm chưa hợp lý và ưu tiên
### P1 — Chưa có thông báo Dịch vụ sau thu tiền
- Đơn CV000029 có 2 loại combo. Trước/sau thanh toán, số database notification của nhân viên Dịch vụ #79 tăng **0**. Dữ liệu đơn có xuất hiện ở danh sách khi gọi GET.
- ThuNganController hiện không gửi StaffNotification cho vai trò Dịch vụ. Danh sách chỉ tự lấy lại dữ liệu mỗi 10 giây khi tab đang hiện; chưa có thông báo/chuông riêng, chưa phải chuyển việc đồng thời theo yêu cầu.
- Nên phát một thông báo theo mã đơn sau transaction thanh toán thành công, chỉ cho Dịch vụ cùng chi nhánh; không gửi cho đơn không combo và không gửi lặp khi xác nhận lại. Cần test thêm nhận sai chi nhánh, nhiều nhân viên, retry và đơn trùng.

### P1 — Xác nhận dùng trạng thái vé cũ có thể cộng chi tiêu/tích điểm hai lần
- Đã tái hiện bằng SQLite in-memory, mô phỏng hai request cùng resolve model vé lúc chưa thanh toán: request thứ nhất hoàn tất, request thứ hai tiếp tục dùng model cũ.
- Đơn 90.000 đ: sau lần đầu tong_tien_da_chi=90.000; sau lượt cũ tiếp tục chạy controller, số này thành **180.000**. Test mong 90.000 nên thất bại. Luồng congChiTieu cũng tăng diem_tich_luy tương ứng.
- Tiền trên bản ghi vé vẫn 90.000; đây là lỗi chi tiêu/tích điểm, không phải bằng chứng khách bị trừ tiền ngân hàng hai lần. Lượt bấm lại tuần tự trên MySQL đã bị chặn như ma trận; mô phỏng trạng thái cũ mới lộ lỗi.
- Nguyên nhân: kiểm tra trạng thái trước transaction; truy vấn các vé chờ thanh toán trong transaction trả rỗng thì vẫn fallback sang vé cũ rồi cộng chi tiêu. Cần khóa và đọc lại trạng thái trong transaction, không fallback thanh toán lại vé đã xử lý, và chỉ phát hiệu ứng phụ một lần.
- Chưa bắn hai request song song thực sự trên MySQL; cần stress test sau sửa. Không làm thay đổi chi tiêu tài khoản local vì ca này dùng DB thử nghiệm riêng.
- Reproducer được lưu ngoài bộ test mặc định ở docs/audits/CounterPaymentRaceAuditTest.php, vì đây là ca lỗi còn mở. Chạy: `php artisan test docs/audits/CounterPaymentRaceAuditTest.php --filter=test_stale_bound_ticket_must_not_credit_customer_twice`. Tại thời điểm audit test thất bại; sau sửa đã **qua 1 test, 3 assertions**.

### P2 — Dịch vụ chưa quản lý bước chuẩn bị
- Chỉ có Chưa giao/Đã giao theo từng dòng; chưa có Nhận chuẩn bị, Đang làm, Sẵn sàng hoặc người đang phụ trách. Do đó chưa thể kiểm tra khách nhìn thấy đồ đã sẵn sàng hay hai nhân viên cùng chuẩn bị một đơn.
- Nên có trạng thái theo đơn, nhận việc có khóa, sau đó xác nhận giao; vẫn giữ chi tiết số lượng theo món. Hàng đợi nên gom theo mã đơn, ưu tiên đơn chờ lâu và có giờ thanh toán/thời gian chờ.

### P2 — Phạm vi ngày trong Dịch vụ chưa rõ
- Trường ngày hiện chỉ lọc thống kê cá nhân, không lọc hàng đợi combo. Danh sách cũng chưa hiển thị ngày/giờ chiếu đủ rõ. Đơn cũ chưa giao có thể nằm lẫn với đơn hôm nay.
- Trong dữ liệu đang chạy không còn dòng cũ trước hôm nay chờ giao để chứng minh một đơn bị lẫn; đây là hạn chế xác nhận từ truy vấn, không phải một ca live thất bại. Nên có Ngày chiếu/Tồn chưa giao riêng, không âm thầm bỏ các đơn khách chưa nhận.

## Bộ kiểm tra tự động và giới hạn
- Bộ mặc định: 171 PHP test qua (1502 assertions), 7 JavaScript test qua. Bao gồm chặn ngoài giờ/hết suất/bảo trì/ngoài chi nhánh, chống dùng lại vé, GET không ghi và thống kê cùng ngày chiếu.
- Ngoài bộ mặc định, ca chẩn đoán trạng thái thanh toán cũ thất bại đúng như lỗi P1 nêu trên; không gộp ca này vào con số 171 đã qua.
- Các tình huống cần thử thêm sau sửa: hai thu ngân xác nhận đồng thời trên MySQL, hai dịch vụ nhận cùng đơn, hai cửa quét cùng QR thực tế, camera/USB và máy in, mất mạng ngay sau server đã cập nhật, thông báo foreground/background và âm thanh.
- Không có thay đổi mã nghiệp vụ trong lần audit này; chỉ thêm báo cáo/reproducer, chuẩn bị dữ liệu và chạy test. Không commit/push.
