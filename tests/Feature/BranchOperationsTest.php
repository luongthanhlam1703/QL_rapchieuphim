<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\DatBaoPhong;
use App\Models\HoanTienTaiQuay;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchOperationsTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $rap;
    private NhanVien $quanLy;
    private NhanVien $thuNgan;
    private PhongChieu $phong;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(12, 0));
        $this->rap = $this->rap('Rạp mẫu');
        $this->quanLy = $this->nhanVien('quan_ly', $this->rap);
        $this->thuNgan = $this->nhanVien('thu_ngan', $this->rap);
        $this->phong = PhongChieu::create(['chi_nhanh_id' => $this->rap->id, 'ten_phong' => 'Phòng 1', 'suc_chua' => 40, 'trang_thai' => 'hoat_dong']);
    }

    public function test_copy_showtimes_previews_private_room_conflicts_and_validates_edits_atomically(): void
    {
        $phim = Phim::create(['ten_phim' => 'Phim mẫu', 'the_loai' => 'Test', 'thoi_luong' => 90, 'trang_thai' => 'dang_chieu', 'ngay_khoi_chieu' => '2026-11-02']);
        $mau = [
            'phim_id' => $phim->id, 'phong_chieu_id' => $this->phong->id, 'gia_ve_goc' => 80000, 'gia_ve_doi' => 160000,
            'ngay_chieu' => '2026-11-30', 'gio_bat_dau' => '14:00', 'gio_ket_thuc' => '15:30',
        ];
        $khac = SuatChieu::create(array_replace($mau, ['gio_bat_dau' => '09:00', 'gio_ket_thuc' => '10:30']));
        $suat = SuatChieu::create($mau);
        $this->don(['bat_dau' => '2026-12-07 13:00', 'ket_thuc' => '2026-12-07 16:00']);
        $tuan = ['nguon' => '2026-11-30', 'dich' => '2026-12-07'];
        $this->actingAs($this->quanLy, 'staff')
            ->get(route('staff.quanly.saochep.xem', ['loai' => 'suat-chieu', ...$tuan]))
            ->assertOk()->assertSee('Trùng lịch chiếu');

        $url = route('staff.quanly.saochep.luu', 'suat-chieu');
        $payload = $tuan + ['chon' => [$khac->id, $suat->id], 'gio' => [
            $khac->id => ['bat_dau' => '09:00', 'ket_thuc' => '10:30'],
            $suat->id => ['bat_dau' => '14:00', 'ket_thuc' => '15:30'],
        ]];
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('lich');
        $this->assertSame(0, SuatChieu::where('ngay_chieu', '2026-12-07')->count());
        $payload['gio'][$suat->id] = ['bat_dau' => '16:15', 'ket_thuc' => '17:45'];
        $this->post($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, SuatChieu::where('ngay_chieu', '2026-12-07')->count());
        $this->postJson($url, $payload)->assertUnprocessable();
    }

    public function test_copy_shift_keeps_attendance_history_and_creates_notification_and_audit(): void
    {
        $ca = $this->ca(['ngay_lam' => '2026-12-01', 'bat_dau_thuc_te' => '2026-12-01 09:00', 'ket_thuc_thuc_te' => '2026-12-01 11:45']);
        $tuan = ['nguon' => '2026-11-30', 'dich' => '2026-12-07'];
        $this->actingAs($this->quanLy, 'staff')->get(route('staff.quanly.saochep.xem', ['loai' => 'ca-lam', ...$tuan]))
            ->assertOk()->assertSee($this->thuNgan->ho_ten);
        $this->post(route('staff.quanly.saochep.luu', 'ca-lam'), $tuan + [
            'chon' => [$ca->id], 'gio' => [$ca->id => ['bat_dau' => '10:00', 'ket_thuc' => '12:00']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $moi = PhanCa::whereDate('ngay_lam', '2026-12-08')->firstOrFail();
        $this->assertNull($moi->bat_dau_thuc_te);
        $this->assertNull($moi->ket_thuc_thuc_te);
        $this->assertSame('10:00', substr($moi->gio_bat_dau, 0, 5));
        $this->assertDatabaseHas('nhat_ky_thao_tac', ['doi_tuong_id' => $moi->id, 'hanh_dong' => 'phan_ca.tao']);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_cashier_submits_after_end_and_manager_must_explain_difference(): void
    {
        $ca = $this->ca();
        $khach = $this->don();
        foreach (['coc' => ['tien_mat', 1500000], 'con_lai' => ['chuyen_khoan', 3500000]] as $loai => [$phuongThuc, $tien]) {
            $khach->thanhToans()->create([
                'loai' => $loai, 'so_tien' => $tien, 'phuong_thuc' => $phuongThuc,
                'da_thu_luc' => '2026-12-03 10:30:00', 'thu_boi' => $this->thuNgan->id,
            ]);
        }
        HoanTienTaiQuay::create([
            'ma_phieu' => 'HT-MAU', 'chi_nhanh_id' => $this->rap->id, 'nhan_vien_id' => $this->thuNgan->id,
            'ten_nhan_vien' => $this->thuNgan->ho_ten, 'ma_don' => 'MAU', 'so_tien' => 50000,
            'ly_do' => 'Mẫu', 'phuong_thuc' => 'tien_mat', 'created_at' => '2026-12-03 11:00:00',
        ]);
        $so = ['tien_mat' => 1490000, 'chuyen_khoan' => 3500000, 'hoan_tien_mat' => 50000, 'hoan_qua_cong' => 0];
        $this->actingAs($this->thuNgan, 'staff')->get(route('staff.thungan.chotca.show', $ca))
            ->assertOk()->assertSee('1.500.000')->assertSee('3.500.000');
        $this->post(route('staff.thungan.chotca.gui', $ca), ['thuc_te' => $so])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(50000, $ca->chotThuNgan()->firstOrFail()->so_he_thong['hoan_tien_mat']);
        $url = route('staff.quanly.chotca.xacnhan', $ca);
        $this->actingAs($this->nhanVien('quan_ly', $this->rap('Rạp khác')), 'staff')->postJson($url)->assertForbidden();
        $this->actingAs($this->quanLy, 'staff')->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('ghi_chu');
        $this->post($url, ['ghi_chu' => 'Thiếu 10.000 đồng tiền mặt.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('staff.quanly.chotca.show', $ca))->assertOk()->assertSee('Thiếu 10.000');
        $this->actingAs($this->thuNgan, 'staff')->postJson(route('staff.thungan.chotca.gui', $ca), ['thuc_te' => $so])->assertUnprocessable();
        $this->assertDatabaseCount('chot_ca_thu_ngan', 1);
    }

    public function test_private_booking_report_uses_payment_and_refund_dates_and_show_date_for_receivables(): void
    {
        $conNo = $this->don();
        $conNo->thanhToans()->create(['loai' => 'coc', 'so_tien' => 1500000, 'phuong_thuc' => 'tien_mat', 'da_thu_luc' => '2026-12-03 10:30:00']);
        $daHuy = $this->don(['trang_thai' => 'da_huy', 'da_thu' => 1000000, 'da_hoan' => 400000, 'huy_luc' => '2026-12-03 10:30:00']);
        $daHuy->thanhToans()->create(['loai' => 'toan_bo', 'so_tien' => 1000000, 'da_thu_luc' => '2026-12-02 10:30:00']);
        $this->actingAs($this->quanLy, 'staff')->get(route('staff.quanly.thongke', ['tu_ngay' => '2026-12-03', 'den_ngay' => '2026-12-03']))
            ->assertOk()->assertSee('Tiền cọc đã thu')->assertViewHas('baoCaoBaoPhong', [
                'coc' => 1500000, 'con_lai' => 0, 'toan_bo' => 0, 'da_hoan' => 400000, 'hoan_qua_doi_soat' => 0, 'thuc_thu' => 1100000,
                'so_don_con_phai_thu' => 1, 'con_phai_thu' => 3500000,
            ]);
    }

    public function test_admin_audits_schedule_change_and_keeps_the_audit_private(): void
    {
        $admin = $this->nhanVien('admin', $this->rap);
        $phim = Phim::create(['ten_phim' => 'Phim nhật ký', 'the_loai' => 'Test', 'thoi_luong' => 90, 'trang_thai' => 'dang_chieu']);
        $data = ['phim_id' => $phim->id, 'phong_chieu_id' => $this->phong->id, 'ngay_chieu' => '2026-12-07',
            'gio_bat_dau' => '16:00', 'gio_ket_thuc' => '17:30', 'gia_ve_goc' => 80000, 'gia_ve_doi' => 160000];
        $this->actingAs($admin, 'staff')->post(route('admin.suatchieu.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $suat = SuatChieu::firstOrFail();
        $this->assertDatabaseHas('nhat_ky_quan_tri', ['nhan_vien_id' => $admin->id, 'doi_tuong' => 'suat_chieu',
            'doi_tuong_id' => $suat->id, 'thao_tac' => 'tao']);
        $this->get(route('admin.nhatky.index', ['doi_tuong' => 'suat_chieu']))->assertOk()->assertSee('Lịch chiếu');
        $this->actingAs($this->quanLy, 'staff')->get(route('admin.nhatky.index'))->assertForbidden();
    }

    private function don(array $data = []): DatBaoPhong
    {
        return DatBaoPhong::create($data + [
            'ma_don' => 'BP-'.strtoupper(\Illuminate\Support\Str::random(14)),
            'chi_nhanh_id' => $this->rap->id, 'phong_chieu_id' => $this->phong->id, 'loai_khach' => 'ca_nhan',
            'nguoi_lien_he' => 'Khách mẫu', 'email' => 'khach@example.test', 'dien_thoai' => '0912345678', 'so_khach' => 20,
            'mong_muon_bat_dau' => '2026-12-03 16:00:00', 'mong_muon_ket_thuc' => '2026-12-03 18:00:00',
            'bat_dau' => '2026-12-03 16:00:00', 'ket_thuc' => '2026-12-03 18:00:00', 'chap_nhan_luc' => '2026-12-03 09:00:00',
            'cach_tra' => 'coc', 'trang_thai' => 'da_xac_nhan', 'tong_tien' => 5000000, 'da_thu' => 1500000,
        ]);
    }

    private function ca(array $data = []): PhanCa
    {
        return PhanCa::create($data + [
            'chi_nhanh_id' => $this->rap->id, 'nhan_vien_id' => $this->thuNgan->id, 'ngay_lam' => '2026-12-03',
            'trang_thai' => 'di_lam', 'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '11:45',
            'bat_dau_thuc_te' => '2026-12-03 09:00:00', 'ket_thuc_thuc_te' => '2026-12-03 11:45:00',
        ]);
    }

    private function rap(string $ten): ChiNhanh
    {
        return ChiNhanh::create(['ten_chi_nhanh' => $ten, 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
    }

    private function nhanVien(string $vaiTro, ChiNhanh $rap): NhanVien
    {
        return NhanVien::create(['chi_nhanh_id' => $rap->id, 'ho_ten' => 'Nhân viên '.$vaiTro,
            'email' => $vaiTro.$rap->id.'@example.test', 'password' => bcrypt('test'), 'vai_tro' => $vaiTro, 'trang_thai' => 'dang_lam']);
    }
}
