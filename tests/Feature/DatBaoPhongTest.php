<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\DatBaoPhong;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class DatBaoPhongTest extends TestCase
{
    use DatabaseMigrations;

    private ChiNhanh $rap;
    private PhongChieu $phong;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 29)->setTime(9, 0));
        config(['mail.default' => 'array', 'services.vnpay.enabled' => false]);
        $this->rap = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp mẫu', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $this->phong = PhongChieu::create(['chi_nhanh_id' => $this->rap->id, 'ten_phong' => 'Phòng 1', 'suc_chua' => 40, 'trang_thai' => 'hoat_dong']);
    }

    public function test_guest_deposit_then_balance_generates_two_receipts_and_one_usher_check_in(): void
    {
        $this->get(route('baophong.create'))->assertOk()->assertSee('Gửi yêu cầu đặt phòng');
        $don = $this->guiDon('coc');
        $this->get(route('baophong.show', $don))->assertForbidden();
        $this->get($don->urlKhach())->assertOk()->assertSee('Chờ duyệt');
        $manager = $this->nhanVien('quan_ly');
        $this->actingAs($manager, 'staff')->get(route('staff.quanly.baophong.show', $don))->assertOk()->assertSee('Báo giá và giữ phòng');
        $this->baoGia($don);
        $this->assertSame('cho_thanh_toan', $don->fresh()->trang_thai);
        $this->assertSame('12:00', $don->fresh()->han_thanh_toan->format('H:i'));
        $this->assertSame(1, $don->thanhToans()->count());
        auth()->shouldUse('web');
        $this->get($don->urlKhach())->assertOk()->assertSee('Đồng ý báo giá');
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect($don->urlKhach())->assertSessionHasNoErrors();
        $cashier = $this->nhanVien('thu_ngan');
        $this->actingAs($cashier, 'staff')->get(route('staff.thungan.baophong.index'))->assertOk()->assertSee('1.500.000');
        $urlThu = route('staff.thungan.baophong.index', ['ma_don' => $don->ma_don]);
        $this->get(route('staff.thungan.index', ['q' => strtolower($don->ma_don)]))->assertRedirect($urlThu);
        $this->get($urlThu)->assertOk()->assertSee('Còn phải thu')->assertSee('1.500.000');
        $lenhCoc = $don->thanhToans()->firstOrFail();
        $url = route('staff.thungan.baophong.xacnhan', $don);
        $this->post($url, ['lenh_id' => $lenhCoc->id, 'phuong_thuc' => 'tien_mat'])->assertRedirect()->assertSessionHasNoErrors();
        $don->refresh();
        $this->assertSame('da_xac_nhan', $don->trang_thai);
        $this->assertSame(1500000, $don->da_thu);
        $this->assertNull($don->ma_vao_rap);
        auth()->shouldUse('web');
        $this->get($don->urlKhach())->assertOk()->assertSee('Biên lai thanh toán')->assertDontSee('Mã QR đón đoàn');
        $this->postJson($url, ['lenh_id' => $lenhCoc->id, 'phuong_thuc' => 'tien_mat'])->assertUnprocessable();
        $lenhConLai = $don->thanhToans()->where('loai', 'con_lai')->firstOrFail();
        $this->assertSame(3500000, $lenhConLai->so_tien);

        $this->travelTo(now()->setTime(13, 30));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        auth()->shouldUse('web');
        $this->get($don->urlKhach())->assertOk()->assertSee('3.500.000')
            ->assertSee('Thanh toán phần còn lại trước 29/11/2026 14:00')->assertDontSee('Mã QR đón đoàn');
        $this->get(route('staff.thungan.baophong.index'))->assertOk()->assertSee('3.500.000');
        $this->post($url, ['lenh_id' => $lenhConLai->id, 'phuong_thuc' => 'chuyen_khoan', 'ma_giao_dich' => 'CK001'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $don->refresh();
        $this->assertSame(5000000, $don->da_thu);
        auth()->shouldUse('web');
        $this->get($don->urlKhach())->assertOk()->assertSee('Mã QR đón đoàn')->assertSee('3.500.000');

        $this->withSession(['staff_last_activity' => now()->timestamp])->actingAs($this->nhanVien('nhan_vien_soat_ve'), 'staff');
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $don->ma_vao_rap])->assertOk()->assertJsonPath('group.guests', 25);
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $don->ma_vao_rap])->assertUnprocessable();
        auth()->shouldUse('web');
        $this->get($don->urlKhach())->assertOk()->assertSee('Đã đón đoàn');
        $this->assertDatabaseCount('thanh_toan_bao_phong', 2);
        $thu = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(4, $thu);
        $this->assertStringContainsString('Tiền cọc 1.500.000 đ', $thu[2]->getOriginalMessage()->getTextBody());
        $this->assertStringContainsString('Phần còn lại 3.500.000 đ', $thu[3]->getOriginalMessage()->getTextBody());
    }

    public function test_account_customer_can_pay_in_full_via_signed_ipn_only_once(): void
    {
        $this->batVnpay();
        $user = User::factory()->create();
        $this->actingAs($user, 'web');
        $don = $this->guiDon('toan_bo');
        $this->actingAs($this->nhanVien('quan_ly'), 'staff');
        $this->baoGia($don);
        $this->actingAs(User::factory()->create(), 'web')->get($don->urlKhach())->assertForbidden();
        $this->actingAs($user, 'web')->get(route('baophong.index'))->assertOk()->assertSee($don->ma_don);
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect()->assertSessionHasNoErrors();
        $this->post($don->urlKhach('baophong.payment.start'))->assertRedirect();
        $lenh = $don->thanhToans()->firstOrFail();
        $this->assertNotNull($lenh->ma_online);
        $data = [
            'vnp_TxnRef' => $lenh->ma_online, 'vnp_TmnCode' => 'RAPTEST1', 'vnp_Amount' => '500000000',
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '123456789',
        ];
        $ipn = route('datve.payment.ipn', ['gateway' => 'vnpay']);
        $this->getJson($ipn.'?'.http_build_query($data + ['vnp_SecureHash' => 'invalid']))->assertJsonPath('RspCode', '97');
        $this->getJson($ipn.'?'.$this->kyIpn(array_replace($data, ['vnp_Amount' => '100'])))->assertJsonPath('RspCode', '04');
        $this->getJson($ipn.'?'.$this->kyIpn($data))->assertJsonPath('RspCode', '00');
        $this->getJson($ipn.'?'.$this->kyIpn($data))->assertJsonPath('RspCode', '02');
        $this->assertSame(5000000, $don->fresh()->da_thu);
        $this->assertNotNull($don->fresh()->ma_vao_rap);
        $this->assertDatabaseCount('thanh_toan_bao_phong', 1);
        $this->get($don->urlKhach())->assertOk()->assertSee('Mã QR đón đoàn')->assertSee('Biên lai thanh toán');
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff')->get(route('staff.thungan.baophong.index'))
            ->assertOk()->assertDontSee($don->ma_don);

        $this->actingAs(NhanVien::where('vai_tro', 'quan_ly')->firstOrFail(), 'staff')
            ->post(route('staff.quanly.baophong.trangthai', $don), [
                'trang_thai' => 'da_huy', 'phan_hoi' => 'Khách yêu cầu hủy.',
                'da_hoan' => 5000000, 'ma_hoan_tien' => 'HOAN001',
            ])->assertRedirect()->assertSessionHasNoErrors();
        $don->refresh();
        $this->assertSame(5000000, $don->da_hoan);
        $this->assertNull($don->ma_vao_rap);
        $this->assertFalse(DatBaoPhong::whereKey($don->id)->giuPhong()->exists());
    }

    public function test_guest_can_pay_both_installments_online_and_go_directly_to_usher(): void
    {
        $this->batVnpay();
        $don = $this->guiDon('coc');
        $this->actingAs($this->nhanVien('quan_ly'), 'staff');
        $this->baoGia($don);
        auth()->shouldUse('web');
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect()->assertSessionHasNoErrors();

        foreach (['coc' => [1500000, '1001'], 'con_lai' => [3500000, '1002']] as $loai => [$soTien, $ma]) {
            $this->post($don->urlKhach('baophong.payment.start'))->assertRedirect();
            $lenh = $don->thanhToans()->where('loai', $loai)->firstOrFail();
            $this->assertSame($soTien, $lenh->so_tien);
            $this->assertNotNull($lenh->ma_online);
            $this->guiIpnThanhCong($lenh->ma_online, $soTien, $ma)->assertJsonPath('RspCode', '00');
            $this->assertNotNull($lenh->fresh()->da_thu_luc);
            if ($loai === 'coc') {
                $this->assertNull($don->fresh()->ma_vao_rap);
            }
        }

        $this->assertSame(5000000, $don->fresh()->da_thu);
        $maQr = $don->fresh()->ma_vao_rap;
        $this->assertNotNull($maQr);
        $this->actingAs($this->nhanVien('nhan_vien_soat_ve'), 'staff');
        $urlQuet = route('staff.soatve.quet');
        $this->postJson($urlQuet, ['ma_ve' => $maQr])->assertUnprocessable()->assertJsonValidationErrors('ma_ve');
        $this->assertNull($don->fresh()->don_doan_luc);

        $this->travelTo(now()->setTime(13, 30));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        $this->postJson($urlQuet, ['ma_ve' => $maQr])->assertOk()->assertJsonPath('group.room', 'Phòng 1');
        $this->assertNotNull($don->fresh()->don_doan_luc);
    }

    public function test_first_payment_ipn_after_hold_expiry_is_flagged_without_restoring_booking(): void
    {
        $this->batVnpay();
        $don = $this->guiDon('toan_bo');
        $this->actingAs($this->nhanVien('quan_ly'), 'staff');
        $this->baoGia($don);
        auth()->shouldUse('web');

        $this->travelTo(now()->setTime(11, 55));
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect()->assertSessionHasNoErrors();
        $this->post($don->urlKhach('baophong.payment.start'))->assertRedirect();
        $lenh = $don->thanhToans()->firstOrFail();
        $this->assertNotNull($lenh->ma_online);

        $this->travelTo(now()->setTime(12, 1));
        $this->guiIpnThanhCong($lenh->ma_online, 5000000, '2001')->assertJsonPath('Message', 'Payment recorded for reconciliation');
        $this->assertFalse(DatBaoPhong::whereKey($don->id)->giuPhong()->exists());
        $this->assertNotNull($lenh->fresh()->can_doi_soat_luc);
        $this->assertNull($lenh->fresh()->da_thu_luc);
        $this->assertSame(0, $don->fresh()->da_thu);
        $this->get($don->urlKhach())->assertOk()->assertSee('Hết hạn giữ phòng')
            ->assertSee('Giao dịch đang chờ đối soát')->assertDontSee('Mã QR đón đoàn');
    }

    public function test_counter_cannot_collect_before_quote_acceptance_or_after_show_starts(): void
    {
        $don = $this->guiDon('coc');
        $this->actingAs($this->nhanVien('quan_ly'), 'staff');
        $this->baoGia($don);
        $cashier = $this->nhanVien('thu_ngan');
        $this->actingAs($cashier, 'staff');
        $url = route('staff.thungan.baophong.xacnhan', $don);
        $lenhCoc = $don->thanhToans()->firstOrFail();
        $thuCoc = ['lenh_id' => $lenhCoc->id, 'phuong_thuc' => 'tien_mat'];
        $this->postJson($url, $thuCoc)->assertUnprocessable()->assertJsonValidationErrors('bao_phong');
        $this->assertNull($lenhCoc->fresh()->da_thu_luc);
        auth()->shouldUse('web');
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($cashier, 'staff')->post($url, $thuCoc)->assertRedirect()->assertSessionHasNoErrors();

        $this->travelTo(now()->setTime(14, 0));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        $lenhConLai = $don->thanhToans()->where('loai', 'con_lai')->firstOrFail();
        $this->postJson($url, ['lenh_id' => $lenhConLai->id, 'phuong_thuc' => 'tien_mat'])
            ->assertUnprocessable()->assertJsonValidationErrors('bao_phong');
        $this->assertNull($lenhConLai->fresh()->da_thu_luc);
        $this->assertSame(1500000, $don->fresh()->da_thu);
        $this->assertNull($don->fresh()->ma_vao_rap);
    }

    public function test_manager_can_close_online_reconciliation_and_late_debit_reopens_it(): void
    {
        $this->batVnpay();
        $don = $this->guiDon('toan_bo');
        $quanLy = $this->nhanVien('quan_ly');
        $this->actingAs($quanLy, 'staff');
        $this->baoGia($don);
        auth()->shouldUse('web');
        $this->post($don->urlKhach('baophong.chapnhan'))->assertRedirect()->assertSessionHasNoErrors();
        $this->post($don->urlKhach('baophong.payment.start'))->assertRedirect();
        $lenh = $don->thanhToans()->firstOrFail();
        $ma = $lenh->ma_online;
        $this->travelTo(now()->setTime(9, 30));

        $urlDanhSach = route('staff.quanly.baophong.index', ['loc' => 'can_doi_soat']);
        $url = route('staff.quanly.baophong.doisoat', $don);
        $this->actingAs($quanLy, 'staff')->get($urlDanhSach)->assertOk()->assertSee($don->ma_don);
        $this->get(route('staff.quanly.baophong.show', $don))->assertOk()->assertSee('Lưu kết quả đối soát');
        $data = ['lenh_id' => $lenh->id, 'ma_online' => $ma, 'ket_qua' => 'khong_thu', 'ma_chung_tu' => 'VNP-KT01',
            'ghi_chu' => 'Đã tra cứu lần đầu.'];
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($lenh->fresh()->ma_online);
        $this->get($urlDanhSach)->assertOk()->assertDontSee($don->ma_don);
        $this->guiIpnThanhCong($ma, 5000000, '2003')->assertJsonPath('RspCode', '02');
        $this->get($urlDanhSach)->assertOk()->assertSee($don->ma_don);
        $this->assertNull($don->fresh()->ma_vao_rap);
        $this->post($url, array_replace($data, ['ket_qua' => 'da_hoan', 'ma_chung_tu' => 'HT-001', 'ghi_chu' => 'Đã hoàn bên VNPAY.']))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get($urlDanhSach)->assertOk()->assertDontSee($don->ma_don);
        $this->assertDatabaseHas('doi_soat_bao_phong', ['ma_online' => $ma, 'ma_giao_dich_phat_sinh' => '2003',
            'chung_tu_hoan_phat_sinh' => 'HT-001']);
    }

    public function test_branch_schedule_blocks_both_booking_directions_until_quote_expires(): void
    {
        $don = $this->guiDon('toan_bo');
        $other = $this->guiDon('toan_bo');
        $this->actingAs($this->nhanVien('quan_ly'), 'staff');
        $this->baoGia($don);
        $this->postJson(route('staff.quanly.baophong.baogia', $other), $this->baoGiaData())->assertUnprocessable();
        $this->get(route('staff.quanly.suatchieu.index', ['ngay_chieu' => '2026-11-29']))->assertOk()->assertSee($don->ma_don);
        $phim = Phim::create(['ten_phim' => 'Phim mẫu', 'the_loai' => 'Test', 'thoi_luong' => 90, 'trang_thai' => 'dang_chieu']);
        $suat = [
            'phim_id' => $phim->id, 'phong_chieu_id' => $this->phong->id, 'ngay_chieu' => '2026-11-29',
            'gio_bat_dau' => '16:14', 'gio_ket_thuc' => '18:00', 'gia_ve_goc' => 50000, 'gia_ve_doi' => 100000,
        ];
        $url = route('staff.quanly.suatchieu.luu');
        $this->postJson($url, $suat)->assertUnprocessable()->assertJsonValidationErrors('gio_bat_dau');
        $this->travelTo(now()->setTime(12, 1));
        $this->withSession(['staff_last_activity' => now()->timestamp]);
        $this->post($url, $suat)->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('staff.quanly.baophong.baogia', $other),
            array_replace($this->baoGiaData(), ['han_thanh_toan' => '2026-11-29T13:00']))->assertUnprocessable();
    }

    private function guiDon(string $cachTra): DatBaoPhong
    {
        $this->post(route('baophong.store'), [
            'chi_nhanh_id' => $this->rap->id, 'loai_khach' => 'to_chuc', 'ten_to_chuc' => 'Đoàn mẫu',
            'nguoi_lien_he' => 'Khách mẫu', 'email' => 'guest@example.test', 'dien_thoai' => '0912345678',
            'so_khach' => 25, 'mong_muon_bat_dau' => '2026-11-29T14:00', 'mong_muon_ket_thuc' => '2026-11-29T16:00',
            'cach_tra' => $cachTra,
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DatBaoPhong::latest('id')->firstOrFail();
    }

    private function baoGiaData(): array
    {
        return [
            'phong_chieu_id' => $this->phong->id, 'bat_dau' => '2026-11-29T14:00', 'ket_thuc' => '2026-11-29T16:00',
            'han_thanh_toan' => '2026-11-29T12:00', 'tong_tien' => 5000000, 'tien_coc' => 1500000,
        ];
    }

    private function baoGia(DatBaoPhong $don): void
    {
        $this->post(route('staff.quanly.baophong.baogia', $don), $this->baoGiaData())->assertRedirect()->assertSessionHasNoErrors();
    }

    private function nhanVien(string $vaiTro): NhanVien
    {
        $nhanVien = NhanVien::create([
            'chi_nhanh_id' => $this->rap->id, 'ho_ten' => 'Nhân viên mẫu', 'email' => $vaiTro.'@example.test',
            'password' => bcrypt('test-password'), 'vai_tro' => $vaiTro, 'trang_thai' => 'dang_lam',
        ]);
        if ($vaiTro !== 'quan_ly') {
            PhanCa::create([
                'chi_nhanh_id' => $this->rap->id, 'nhan_vien_id' => $nhanVien->id, 'ngay_lam' => now()->toDateString(),
                'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '22:00', 'trang_thai' => 'di_lam',
                'bat_dau_thuc_te' => now(),
            ]);
        }

        return $nhanVien;
    }

    private function kyIpn(array $data): string
    {
        ksort($data);
        $query = http_build_query($data);

        return $query.'&vnp_SecureHash='.hash_hmac('sha512', $query, 'test-key');
    }

    private function batVnpay(): void
    {
        config([
            'services.vnpay.enabled' => true, 'services.vnpay.tmn_code' => 'RAPTEST1',
            'services.vnpay.hash_secret' => 'test-key', 'services.vnpay.url' => 'https://example.test/pay',
        ]);
    }

    private function guiIpnThanhCong(string $thamChieu, int $soTien, string $maGiaoDich)
    {
        $data = [
            'vnp_TxnRef' => $thamChieu, 'vnp_TmnCode' => 'RAPTEST1', 'vnp_Amount' => (string) ($soTien * 100),
            'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => $maGiaoDich,
        ];

        return $this->getJson(route('datve.payment.ipn', ['gateway' => 'vnpay']).'?'.$this->kyIpn($data));
    }
}
