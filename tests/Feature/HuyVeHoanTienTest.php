<?php

namespace Tests\Feature;

use App\Models\{ChiNhanh, ComboDichVu, Ghe, HangKhachHang, NhanVien, PhanCa, PhieuHoanTien, Phim, PhongChieu, SuatChieu, ThanhToanOnline, User, Ve, VeCombo, VeGiamGia};
use App\Services\{GiamGiaService, HuyVeService, ThongKeService};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HuyVeHoanTienTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $rap;
    private SuatChieu $suat;
    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'Asia/Ho_Chi_Minh'));
        $this->rap = $this->chiNhanh('Rạp A');
        $phong = PhongChieu::create(['chi_nhanh_id' => $this->rap->id, 'ten_phong' => 'Phòng 1', 'suc_chua' => 20, 'trang_thai' => 'hoat_dong']);
        $phim = Phim::create(['ten_phim' => 'Phim kiểm thử', 'the_loai' => 'Hành động', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $this->suat = SuatChieu::create(['phim_id' => $phim->id, 'phong_chieu_id' => $phong->id, 'ngay_chieu' => today()->toDateString(),
            'gio_bat_dau' => '12:00:00', 'gio_ket_thuc' => '14:00:00', 'gia_ve_goc' => 90000]);
        $this->khach = User::factory()->create();
        $this->actingAs($this->khach);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_request_holds_seat_and_customer_can_keep_the_ticket(): void
    {
        Storage::fake('local');
        $ve = $this->ve();
        $detail = route('datve.chitietve', $ve);
        $this->get($detail)->assertOk()->assertSee('Yêu cầu trả vé')->assertSee('name="ly_do[]"', false)->assertSee('name="anh_minh_chung"', false);
        $this->from($detail)->delete(route('datve.huyve', $ve))->assertSessionHasErrorsIn('traVe', ['ly_do']);
        $this->yeuCau($ve, ['anh_minh_chung' => UploadedFile::fake()->image('anh.png')])->assertRedirect($detail);
        $ve->refresh();
        $this->assertSame('da_thanh_toan', $ve->trang_thai);
        $this->assertTrue($ve->huy_cho_xac_nhan_den->eq(now()->addMinute()));
        $this->assertDatabaseCount('phieu_hoan_tien', 0);
        $this->get(route('datve.chonghe', $this->suat))->assertOk()->assertViewHas('soChoTrong', 0);
        $this->get(route('datve.danhsachve'))->assertOk()->assertSee('Đang chờ hủy');
        $this->getJson(route('datve.trangthaihuy', $ve))->assertExactJson(['trang_thai' => 'cho_huy', 'giay_con_lai' => 60]);
        Storage::disk('local')->assertExists($ve->huy_du_lieu_cho['anh']);
        $this->post(route('datve.giuve', $ve))->assertRedirect($detail);
        $this->assertNull($ve->fresh()->huy_cho_xac_nhan_den);
        Storage::disk('local')->assertMissing($ve->huy_du_lieu_cho['anh']);
    }

    public function test_confirmation_releases_seat_and_refunds_only_goods_not_delivered(): void
    {
        Storage::fake('local');
        $ve = $this->ve();
        $combo = ComboDichVu::create(['ten_combo' => 'Bắp', 'gia' => 12000, 'con_ban' => true]);
        VeCombo::create(['ve_id' => $ve->id, 'combo_dich_vu_id' => $combo->id, 'so_luong' => 2, 'don_gia' => 12000, 'da_giao' => true]);
        $this->yeuCau($ve, ['ly_do_khac' => 'Thay đổi chuyến đi', 'anh_minh_chung' => UploadedFile::fake()->image('anh.png')]);
        $this->travel(30)->seconds();
        $this->post(route('datve.xacnhanhuy', $ve))->assertSessionHasNoErrors();
        $this->post(route('datve.xacnhanhuy', $ve))->assertSessionHasErrors('loi');
        $phieu = PhieuHoanTien::sole();
        $this->assertSame('da_huy', $ve->fresh()->trang_thai);
        $this->assertSame(90000, (int) $phieu->so_tien_ve);
        $this->assertSame(24000, (int) $phieu->so_tien_khong_hoan);
        $this->assertSame(66000, (int) $phieu->so_tien_hoan);
        $this->assertStringContainsString('Thay đổi chuyến đi', $phieu->ly_do);
        Storage::disk('local')->assertExists($phieu->anh_minh_chung);
        $this->get(route('datve.chonghe', $this->suat))->assertOk()->assertViewHas('soChoTrong', 1);
        $this->get(route('datve.danhsachve', ['trang_thai' => 'hoan_tien']))->assertOk()->assertSee('Chờ xử lý')->assertSee('66.000 đ');
    }

    public function test_expired_requests_are_finalized_by_service_status_and_command(): void
    {
        $ves = collect(range(1, 3))->map(fn () => $this->ve());
        foreach ($ves as $ve) {
            $this->yeuCau($ve)->assertSessionHasNoErrors();
        }
        $this->travel(59)->seconds();
        $this->assertSame(0, app(HuyVeService::class)->chotHuyHetHan());
        $this->travel(1)->second();
        $this->post(route('datve.giuve', $ves[0]))->assertSessionHasErrors();
        $this->getJson(route('datve.trangthaihuy', $ves[0]))->assertExactJson(['trang_thai' => 'da_huy', 'giay_con_lai' => 0]);
        $this->assertSame(1, app(HuyVeService::class)->chotHuyHetHan($this->khach->id, $ves[1]->id));
        $this->artisan('ve:chot-huy')->expectsOutput('Đã chốt hủy 1 vé.')->assertSuccessful();
        $this->assertDatabaseCount('phieu_hoan_tien', 3);
    }

    public function test_scan_clears_pending_cancellation(): void
    {
        $ve = $this->ve();
        $this->suat->update(['gio_bat_dau' => '10:30:00']);
        // Giả lập một yêu cầu đang chờ khi vé đủ điều kiện soát, để khóa nhánh tranh chấp.
        $ve->update(['huy_cho_xac_nhan_den' => now()->addMinute()]);
        $this->actingAs($this->nhanVien('nhan_vien_soat_ve'), 'staff')
            ->postJson(route('staff.soatve.quet'), ['ma_ve' => $ve->ma_ve])->assertOk();
        $this->travel(1)->minute();
        $this->artisan('ve:chot-huy')->assertSuccessful();
        $this->assertNull($ve->fresh()->huy_cho_xac_nhan_den);
        $this->assertSame('da_thanh_toan', $ve->fresh()->trang_thai);
        $this->assertDatabaseCount('phieu_hoan_tien', 0);
    }

    public function test_foreign_customer_cannot_access_cancellation_actions(): void
    {
        $ve = $this->ve();
        $this->actingAs(User::factory()->create());
        $this->yeuCau($ve)->assertForbidden();
        $this->post(route('datve.giuve', $ve))->assertForbidden();
        $this->post(route('datve.xacnhanhuy', $ve))->assertForbidden();
        $this->getJson(route('datve.trangthaihuy', $ve))->assertForbidden();
    }

    public function test_full_order_cancellation_restores_one_voucher_use_and_keeps_loyalty_until_refund(): void
    {
        HangKhachHang::where('ma_hang', 'dong')->update(['muc_chi_tieu_den' => 99999, 'giam_gia_dau_thang_phan_tram' => 5]);
        HangKhachHang::create(['ma_hang' => 'CAO', 'ten_hang' => 'Bạc', 'muc_chi_tieu_tu' => 100000,
            'dang_hoat_dong' => true, 'giam_gia_dau_thang_phan_tram' => 5]);
        $ves = [$this->ve(), $this->ve()];
        $this->khach->dongBoChiTieuTuVe();
        $this->assertSame('Bạc', $this->khach->fresh()->cap_bac);
        $ma = VeGiamGia::create(['ma_giam_gia' => 'TRA-VE', 'ten_chuong_trinh' => 'Hoàn lượt', 'gia_tri_giam' => 10, 'so_luong_da_dung' => 1]);
        $don = ThanhToanOnline::create(['user_id' => $this->khach->id, 'ma_don' => 'DON-TRA-VE', 'cong_thanh_toan' => 'vnpay',
            've_ids' => array_map(fn ($ve) => $ve->id, $ves), 'tong_tien' => 180000, 'trang_thai' => 'da_thanh_toan', 'ma_giam_gia' => $ma->ma_giam_gia]);
        $this->yeuCau($ves[0]);
        $this->assertNotNull($ves[1]->fresh()->huy_cho_xac_nhan_den);
        $this->assertSame(1, $ma->fresh()->so_luong_da_dung);
        $this->assertFalse(app(GiamGiaService::class)->thongTinUuDaiDauThang($this->khach->fresh())['du_dieu_kien']);
        $this->post(route('datve.xacnhanhuy', $ves[1]))->assertSessionHasNoErrors();
        $this->post(route('datve.xacnhanhuy', $ves[1]))->assertSessionHasErrors();
        $this->get(route('profile.edit'))->assertOk();
        $this->assertSame('Bạc', $this->khach->fresh()->cap_bac);
        $this->assertSame(0, $ma->fresh()->so_luong_da_dung);
        $this->assertTrue($don->fresh()->du_lieu_nhan['da_hoan_luot_ma']);
        $this->assertTrue(app(GiamGiaService::class)->thongTinUuDaiDauThang($this->khach->fresh())['du_dieu_kien']);
    }

    public function test_only_successful_refunds_reduce_net_loyalty_spend(): void
    {
        $ves = collect(range(1, 4))->map(fn () => $this->ve(['ma_dat_ve' => 'DON-4-GHE', 'tong_tien' => 80000]));
        $this->donNhieuGhe($ves);
        $veBiTuChoi = $this->ve();
        $veChuaTra = $this->ve(['trang_thai' => 'da_huy']);
        $combo = ComboDichVu::create(['ten_combo' => 'Bắp', 'gia' => 20000, 'con_ban' => true]);
        VeCombo::create(['ve_id' => $ves[0]->id, 'combo_dich_vu_id' => $combo->id, 'so_luong' => 1, 'don_gia' => 20000, 'da_giao' => true]);

        $this->get(route('profile.edit'))->assertOk();
        $this->assertSame(380000, (int) $this->khach->fresh()->diem_tich_luy);
        foreach ([$ves[0], $veBiTuChoi] as $ve) {
            $this->yeuCau($ve)->assertSessionHasNoErrors();
            $this->post(route('datve.xacnhanhuy', $ve))->assertSessionHasNoErrors();
        }
        $this->get(route('profile.edit'))->assertOk();
        $this->assertSame(380000, (int) $this->khach->fresh()->tong_tien_da_chi);

        $hoanThanh = $ves[0]->phieuHoanTien()->sole();
        $tuChoi = $veBiTuChoi->phieuHoanTien()->sole();
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff');
        foreach ([$hoanThanh, $tuChoi] as $phieu) {
            $this->post(route('staff.thungan.hoantien.nhan', $phieu))->assertSessionHasNoErrors();
        }
        $this->post(route('staff.thungan.hoantien.tuchoi', $tuChoi), ['ghi_chu_xu_ly' => 'Không đủ điều kiện'])->assertSessionHasNoErrors();
        $this->assertSame(380000, (int) $this->khach->fresh()->diem_tich_luy);
        $this->post(route('staff.thungan.hoantien.hoantat', $hoanThanh), ['chung_tu_hoan' => 'REF-001'])->assertSessionHasNoErrors();
        $this->assertSame(270000, (int) $hoanThanh->fresh()->so_tien_hoan);
        $this->assertSame(110000, (int) $this->khach->fresh()->diem_tich_luy);
        $this->post(route('staff.thungan.hoantien.hoantat', $hoanThanh))->assertSessionHasErrors('loi');
        $this->actingAs($this->khach, 'web')->get(route('profile.edit'))->assertOk();
        $this->assertSame(110000, (int) $this->khach->fresh()->tong_tien_da_chi);
        $this->assertSame('da_huy', $veChuaTra->fresh()->trang_thai);
    }

    public function test_one_online_ticket_cancels_four_seats_and_refunds_the_net_order_total(): void
    {
        $ves = collect(range(1, 4))->map(fn () => $this->ve([
            'ma_dat_ve' => 'DON-4-GHE', 'bill_ghe_ngoi' => 'A1, A2, A3, A4', 'tong_tien' => 80000,
        ]));
        $this->donNhieuGhe($ves);
        $this->get(route('datve.danhsachve'))->assertOk()
            ->assertViewHas('veList', fn ($list) => $list->total() === 1)->assertSee('A1, A2, A3, A4');
        $this->yeuCau($ves[0])->assertSessionHasNoErrors();
        $this->post(route('datve.giuve', $ves[3]))->assertSessionHasNoErrors();
        $this->assertSame(0, Ve::whereNotNull('huy_cho_xac_nhan_den')->count());
        $this->yeuCau($ves[1])->assertSessionHasNoErrors();
        $this->assertSame(4, Ve::where('trang_thai', 'da_thanh_toan')->whereNotNull('huy_cho_xac_nhan_den')->count());
        $this->post(route('datve.xacnhanhuy', $ves[3]))->assertSessionHasNoErrors();
        $phieu = PhieuHoanTien::sole();
        $this->assertSame(290000, (int) $phieu->so_tien_hoan);
        $this->assertSame(4, $phieu->vesNhom()->where('trang_thai', 'da_huy')->count());
        $this->get(route('datve.chitietve', $ves[0]))->assertOk()->assertSee('290.000 đ');
    }

    public function test_cancelling_legacy_partial_order_deducts_an_existing_refund(): void
    {
        $ves = collect(range(1, 4))->map(fn () => $this->ve(['ma_dat_ve' => 'DON-4-GHE', 'tong_tien' => 80000]));
        $this->donNhieuGhe($ves);
        $ves[3]->update(['trang_thai' => 'da_huy']);
        $daHoan = $ves[3]->phieuHoanTien()->create([
            'chi_nhanh_id' => $this->rap->id, 'user_id' => $this->khach->id,
            'nguon_dat' => 'online', 'phuong_thuc' => 'cong_thanh_toan',
            'so_tien_ve' => 80000, 'so_tien_hoan' => 80000, 'nguon_huy' => 'khach_tu_huy', 'trang_thai' => 'da_hoan',
        ]);
        $this->yeuCau($ves[0])->assertSessionHasNoErrors();
        $this->travel(60)->seconds();
        $this->artisan('ve:chot-huy')->assertSuccessful();
        $moi = PhieuHoanTien::whereKeyNot($daHoan->id)->sole();
        $this->assertSame(210000, (int) $moi->so_tien_hoan);
        $this->assertSame(3, $moi->vesNhom()->where('trang_thai', 'da_huy')->count());
        $this->assertSame('da_hoan', $daHoan->fresh()->trang_thai);
    }

    public function test_used_seat_prevents_cancellation_of_the_whole_online_ticket(): void
    {
        $ves = collect(range(1, 4))->map(fn () => $this->ve(['ma_dat_ve' => 'DON-4-GHE', 'tong_tien' => 80000]));
        $this->donNhieuGhe($ves);
        $this->yeuCau($ves[0])->assertSessionHasNoErrors();
        $ves[2]->update(['da_soat_ve' => true]);
        $this->post(route('datve.xacnhanhuy', $ves[1]))->assertSessionHasErrors('loi');
        $this->assertSame(4, Ve::where('trang_thai', 'da_thanh_toan')->whereNull('huy_cho_xac_nhan_den')->count());
        $this->assertDatabaseCount('phieu_hoan_tien', 0);
    }

    public function test_branch_cashier_claims_once_and_system_generates_the_refund_reference(): void
    {
        Storage::fake('local');
        $ve = $this->ve();
        $this->yeuCau($ve, ['anh_minh_chung' => UploadedFile::fake()->image('anh.png')]);
        $this->post(route('datve.xacnhanhuy', $ve));
        $phieu = PhieuHoanTien::sole();
        $outside = $this->nhanVien('thu_ngan', $this->chiNhanh('Rạp B'));
        $this->actingAs($outside, 'staff')->get(route('staff.thungan.hoantien.index'))->assertOk()->assertDontSee($ve->ma_ve);
        $this->postJson(route('staff.thungan.hoantien.nhan', $phieu))->assertForbidden();
        $this->get(route('staff.thungan.hoantien.anh', $phieu))->assertForbidden();
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff');
        $this->get(route('staff.thungan.hoantien.anh', $phieu))->assertDownload();
        $this->post(route('staff.thungan.hoantien.nhan', $phieu))->assertSessionHasNoErrors();
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff')->post(route('staff.thungan.hoantien.nhan', $phieu))->assertSessionHasErrors('loi');
        $this->postJson(route('staff.thungan.hoantien.hoantat', $phieu))->assertForbidden();
        $this->actingAs($phieu->fresh()->nhanVienXuLy, 'staff')->get(route('staff.thungan.hoantien.index'))
            ->assertOk()->assertSee($ve->ma_ve)->assertSee('name="chung_tu_hoan"', false);
        $this->postJson(route('staff.thungan.hoantien.hoantat', $phieu))->assertUnprocessable()->assertJsonValidationErrors('chung_tu_hoan');
        $this->post(route('staff.thungan.hoantien.hoantat', $phieu), ['chung_tu_hoan' => 'REF-002'])->assertSessionHasNoErrors();
        $phieu->refresh();
        $this->assertSame('da_hoan', $phieu->trang_thai);
        $this->assertSame('REF-002', $phieu->ma_giao_dich_hoan);
        $this->post(route('staff.thungan.hoantien.hoantat', $phieu))->assertSessionHasErrors('loi');
        $this->assertSame($phieu->ma_giao_dich_hoan, $phieu->fresh()->ma_giao_dich_hoan);
        $this->get(route('staff.thungan.hoantien.index', ['tab' => 'da_xu_ly']))->assertOk()
            ->assertSee('Mã tham chiếu hoàn tiền')->assertSee($phieu->ma_giao_dich_hoan);
        $this->assertSame(0, app(ThongKeService::class)->tienChoHoanTra($this->rap->id)['so_ve']);
        $this->assertSame('Đã hoàn tiền vé', $this->khach->notifications()->latest()->get()
            ->first(fn ($notification) => $notification->data['loai'] === 'hoan_tien')->data['tieu_de']);
    }

    public function test_only_the_assigned_cashier_sees_the_full_linked_account_while_processing_a_refund(): void
    {
        $ve = $this->ve();
        $this->yeuCau($ve);
        $this->post(route('datve.xacnhanhuy', $ve));
        $phieu = PhieuHoanTien::sole();
        $url = route('staff.thungan.hoantien.index');
        $thuNgan = $this->nhanVien('thu_ngan');

        $this->actingAs($thuNgan, 'staff')->get($url)->assertOk()
            ->assertSee('Khách chưa liên kết ngân hàng hoặc ví điện tử.');

        $soTaiKhoan = '0012345678';
        $lienKet = $this->khach->bankLink()->make();
        $lienKet->forceFill(['bank_name' => 'MoMo', 'account_holder_name' => 'Nguyễn Văn Kiểm Thử', 'account_number' => $soTaiKhoan])->save();
        $this->get($url)->assertOk()->assertSee('MoMo')->assertSee('Nguyễn Văn Kiểm Thử')
            ->assertSee('•••• 5678')->assertDontSee($soTaiKhoan);

        $this->post(route('staff.thungan.hoantien.nhan', $phieu))->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee($soTaiKhoan)->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff')->get($url)->assertOk()
            ->assertSee('•••• 5678')->assertDontSee($soTaiKhoan);
        $this->actingAs($this->nhanVien('thu_ngan', $this->chiNhanh('Rạp khác')), 'staff')->get($url)->assertOk()
            ->assertDontSee('Nguyễn Văn Kiểm Thử')->assertDontSee($soTaiKhoan);

        $this->actingAs($thuNgan, 'staff')
            ->post(route('staff.thungan.hoantien.hoantat', $phieu), ['chung_tu_hoan' => 'REF-003'])->assertSessionHasNoErrors();
        $this->get(route('staff.thungan.hoantien.index', ['tab' => 'da_xu_ly']))->assertOk()
            ->assertSee('•••• 5678')->assertDontSee($soTaiKhoan);
    }

    public function test_admin_paid_cancellation_and_cashier_rejection_preserve_reason(): void
    {
        $ve = $this->ve(['nguon_dat' => 'truc_tiep']);
        $chuaTra = $this->ve(['trang_thai' => 'cho_thanh_toan']);
        $this->actingAs($this->nhanVien('admin'), 'staff');
        foreach ([$ve, $chuaTra] as $ticket) {
            $this->post(route('admin.ve.huydaccach', $ticket), ['ly_do' => 'Suất chiếu thay đổi'])->assertSessionHasNoErrors();
        }
        $phieu = PhieuHoanTien::sole();
        $this->assertSame('admin_huy', $phieu->nguon_huy);
        $this->assertSame('tien_mat', $phieu->phuong_thuc);
        $this->actingAs($this->nhanVien('thu_ngan'), 'staff')->post(route('staff.thungan.hoantien.nhan', $phieu));
        $this->postJson(route('staff.thungan.hoantien.hoantat', $phieu))->assertUnprocessable()->assertJsonValidationErrors('xac_nhan_tien_mat');
        $this->post(route('staff.thungan.hoantien.tuchoi', $phieu), ['ghi_chu_xu_ly' => 'Đã đối chiếu với khách'])->assertSessionHasNoErrors();
        $this->actingAs($this->khach, 'web')->get(route('datve.chitietve', $ve))->assertOk()->assertSee('Bị từ chối')->assertSee('Đã đối chiếu với khách');
    }

    public function test_migration_backfills_only_previously_paid_cancelled_online_tickets(): void
    {
        $cu = $this->ve(['trang_thai' => 'da_huy', 'bill_ngay_giao_dich' => now()]);
        $this->ve(['trang_thai' => 'da_huy']);
        $this->ve(['trang_thai' => 'da_huy', 'nguon_dat' => 'truc_tiep', 'bill_ngay_giao_dich' => now()]);
        $migration = require database_path('migrations/2026_11_24_000002_create_phieu_hoan_tien.php');
        $migration->down();
        $migration->up();
        $phieu = PhieuHoanTien::sole();
        $this->assertSame($cu->id, $phieu->ve_id);
        $this->assertSame('cho_xu_ly', $phieu->trang_thai);
        $this->assertSame(90000, (int) $phieu->so_tien_hoan);
    }

    private function yeuCau(Ve $ve, array $them = [])
    {
        return $this->delete(route('datve.huyve', $ve), array_replace(['ly_do' => ['doi_lich']], $them));
    }

    private function donNhieuGhe($ves): void
    {
        ThanhToanOnline::create(['user_id' => $this->khach->id, 'ma_don' => 'DON-4-GHE', 'cong_thanh_toan' => 'vnpay',
            've_ids' => $ves->pluck('id')->all(), 'tong_tien_goc' => 320000, 'tong_tien' => 290000,
            'tien_giam' => 30000, 'trang_thai' => 'da_thanh_toan']);
    }

    private function ve(array $them = []): Ve
    {
        $soGhe = Ghe::count() + 1;
        $ghe = Ghe::create(['phong_chieu_id' => $this->suat->phong_chieu_id, 'ky_hieu_ghe' => 'A'.$soGhe, 'loai_ghe' => 'thuong']);

        return Ve::create(array_replace(['user_id' => $this->khach->id, 'suat_chieu_id' => $this->suat->id, 'ghe_id' => $ghe->id,
            'ma_ve' => 'VE-TRA-'.$soGhe, 'nguon_dat' => 'online', 'tong_tien' => 90000, 'trang_thai' => 'da_thanh_toan',
            'da_soat_ve' => false], $them));
    }

    private function chiNhanh(string $ten): ChiNhanh
    {
        return ChiNhanh::create(['ten_chi_nhanh' => $ten, 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
    }

    private function nhanVien(string $vaiTro, ?ChiNhanh $rap = null): NhanVien
    {
        $rap ??= $this->rap;
        $nv = NhanVien::create(['chi_nhanh_id' => $rap->id, 'ho_ten' => $vaiTro, 'email' => uniqid().'@test.local',
            'password' => bcrypt('test'), 'vai_tro' => $vaiTro, 'trang_thai' => 'dang_lam']);
        PhanCa::create(['chi_nhanh_id' => $rap->id, 'nhan_vien_id' => $nv->id, 'ngay_lam' => today()->toDateString(),
            'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '23:00', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now()]);

        return $nv;
    }
}
