# Dữ liệu rạp Đà Nẵng

## ID chi nhánh

Ngày 28/10/2026, ID chi nhánh đã được đổi theo công thức `ID mới = ID cũ + 1000`:
`1→1001`, `2→1002`, `4→1004`, `5→1005`, `6→1006`, `7→1007`, `8→1008`,
`9→1009`, `10→1010`, `11→1011`, `12→1012`. ID tự tăng tiếp theo là 1013.
Không đánh lại ID khi xóa; dùng STT và tổng số rạp để đếm liên tục.
Đã cập nhật `chi_nhanh_id` trong `nhan_vien`, `phong_chieu`, `phan_ca`.
Các liên kết gián tiếp tới ghế, suất chiếu, vé, thanh toán và bảo trì giữ nguyên.
Snapshot trước thay đổi: `branch_ids_backup_20261028.sql` tại gốc dự án;
file này chứa dữ liệu khôi phục bốn bảng, chỉ khôi phục khi ứng dụng ngừng ghi.
Email đăng nhập của nhân viên giữ nguyên, dù có chứa số ID cũ trong tên email.
Các seeder nhân viên/phòng lấy chi nhánh từ database, không gán cứng ID 1/2.
Migration `2026_10_28_000001_start_branch_ids_at_1001` đặt điểm bắt đầu
AUTO_INCREMENT là 1001 trên MySQL mới; không đổi lại ID dữ liệu hiện hữu.

## Nhân viên mẫu theo chi nhánh

`php artisan db:seed --class=BranchStaffSeeder --force` bổ sung chức vụ
đang thiếu cho mỗi chi nhánh: quản lý, thu ngân, bán vé, dịch vụ, soát vé,
kỹ thuật viên. Mỗi tài khoản gắn một `chi_nhanh_id`; không tạo admin/chủ,
không sửa tài khoản có sẵn và không kích hoạt lại nhân viên đã nghỉ.
Chạy lại không thêm người nếu các chức vụ đã đủ nhân viên đang làm.

Ngày 28/10/2026 đã bổ sung 18 tài khoản cho chi nhánh 10 (nay là 1010, RIO Hoà Khánh),
11 (nay là 1011, CGV MM Supercenter), 12 (nay là 1012, Zone7). Email dạng
`<vai_tro>.cn<id>@rap.test`, ví dụ `quan_ly.cn10@rap.test`.
Mật khẩu tài khoản mẫu mới: `123456`. Đây là dữ liệu thử nghiệm trong dự án,
không phải danh tính nhân viên thực tế. Số điện thoại được để trống.

## Suất chiếu

Chạy cập nhật rạp và bổ sung suất chiếu còn lại của tuần hiện tại (giờ Việt Nam):

```sh
php artisan db:seed --class=DaNangCurrentWeekSeeder --force
```

Tuần tính từ thứ Hai đến Chủ nhật. Khung giờ: 09:00, 12:00, 15:00,
18:00, 21:00. Không thêm suất đã qua hoặc còn dưới 30 phút, không chiếu
trước ngày khởi chiếu, không trùng lịch phòng và chừa 15 phút dọn phòng.
Chạy lại không thêm trùng suất đã có. Giữ nguyên suất chiếu và vé hiện hữu.

Tên/địa chỉ rạp có thật; phim lấy từ dữ liệu dự án. Lịch, giá vé (80.000đ
ngày thường, 90.000đ cuối tuần; ghế đôi gấp hai) và phòng/ghế mẫu **là dữ
liệu mô phỏng**, không phải lịch hay giá bán chính thức của các hãng.
Số điện thoại mẫu được bỏ trống vì chưa có thông tin xác minh.
Khu vực dùng bộ lọc quận cũ hiện có của ứng dụng.

Rà soát bổ sung ngày 27/10/2026 trong phạm vi 6 quận cũ trên giao diện:
11 rạp gồm Hải Châu (4), Thanh Khê (4), Sơn Trà (1), Liên Chiểu (2).
Chưa xác minh được rạp chiếu phim thương mại đang hoạt động tại Cẩm Lệ
và Ngũ Hành Sơn nên giữ số lượng 0. Theo yêu cầu bổ sung, danh mục có
Zone7 Mini Cinema (27 Đào Tấn), ghi rõ là rạp mini/phòng chiếu riêng tư.
Phòng, ghế, suất và giá của Zone7 cũng là mô phỏng cho dự án.
Sân khấu, điểm chiếu cộng đồng theo sự kiện và dự án chưa khai trương
không được coi là cụm rạp bán vé theo suất. Không gán rạp quận khác để lấp bộ lọc.
Địa chỉ Hải Châu dùng tên phường/quận cũ theo danh sách người dùng cung cấp.
Phạm vi này không bao gồm Hội An/Tam Kỳ thuộc địa giới Đà Nẵng mở rộng.

Các bản ghi rạp mẫu được đổi tên tại chỗ để giữ liên kết phòng, nhân viên,
suất chiếu và vé. Bảng đối chiếu nằm trong `DaNangCinemaSeeder::CINEMAS`.
Hai seeder rạp cũ cũng dùng danh mục này để không tạo lại tên giả.

Nguồn đối chiếu ngày 27/10/2026:

- CGV Vĩnh Trung Plaza: https://www.cgv.vn/en/cinox/site/cgv-vinh-trung-plaza
- CGV Vincom Đà Nẵng: https://vnpay.vn/ve-xem-phim/rap/cgv/cgv-vincom-da-nang-99
- Metiz Cinema (Helio): https://helio.vn/vi/news/co-gi-thu-vi-tai-metiz-cinema-rap-chieu-phim-hien-dai-chat-luong-tai-da-nang.html
- Starlight: https://starlight.vn/uu-dai/dia-chi-rap-1034.html
- Lotte Đà Nẵng: https://vnpay.vn/ve-xem-phim/rap/lotte-cinema/lotte-da-nang-269
- Galaxy Coop: https://www.galaxycine.vn/rap-gia-ve/galaxy-da-nang/
- Galaxy CineX: https://www.galaxycine.vn/rap-gia-ve/galaxy-cinex-aeon-mall-thanh-khe/
- Rạp Lê Độ: https://ttvhda.danang.gov.vn/tin-tuc/cua-so-dien-anh.html
- RIO Hoà Khánh: https://www.riocinemas.vn/lich-chieu.html
- CGV MM Supercenter: https://www.cgv.vn/default/newsoffer/cgv-mmd-promo/
- Địa chỉ CGV MM Supercenter: https://www.momo.vn/cinema/rap/cgv/cgv-mm-supercenter-da-nang-521
- Tổng quan từ Cổng thông tin du lịch Đà Nẵng: https://danangfantasticity.com/en/watching-movies-in-da-nang
- Zone7 Mini Cinema (địa chỉ và loại hình): https://zone7cine.com/
