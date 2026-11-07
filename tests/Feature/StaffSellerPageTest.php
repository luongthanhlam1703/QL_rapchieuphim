<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffSellerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_redesigned_seller_tabs_render_and_keep_showtimes_scoped_to_staff_branch(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 28)->setTime(10, 0));
        $branches = collect(['Rạp của tôi', 'Rạp khác'])->map(fn ($name) => ChiNhanh::create([
            'ten_chi_nhanh' => $name, 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong',
        ]));
        $staff = NhanVien::create(['ho_ten' => 'Người bán vé', 'email' => 'seller@example.test',
            'password' => bcrypt('123456'), 'chi_nhanh_id' => $branches[0]->id,
            'vai_tro' => 'nhan_vien_ban_ve', 'trang_thai' => 'dang_lam']);
        \App\Models\PhanCa::create([
            'chi_nhanh_id' => $staff->chi_nhanh_id, 'nhan_vien_id' => $staff->id,
            'ngay_lam' => now()->toDateString(), 'gio_bat_dau' => '09:00:00',
            'gio_ket_thuc' => '17:00:00', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now(),
        ]);
        foreach ($branches as $index => $branch) {
            $room = PhongChieu::create(['chi_nhanh_id' => $branch->id, 'ten_phong' => 'Phòng 1', 'suc_chua' => 1, 'trang_thai' => 'hoat_dong']);
            Ghe::create(['phong_chieu_id' => $room->id, 'ky_hieu_ghe' => 'A1', 'loai_ghe' => 'thuong', 'gia_them' => 0]);
            $film = Phim::create(['ten_phim' => 'Phim chi nhánh ' . $index, 'the_loai' => 'Hài', 'thoi_luong' => 100, 'trang_thai' => 'dang_chieu']);
            $shows[] = SuatChieu::create(['phim_id' => $film->id, 'phong_chieu_id' => $room->id, 'ngay_chieu' => '2026-10-28',
                'gio_bat_dau' => '19:00:00', 'gio_ket_thuc' => '20:40:00', 'gia_ve_goc' => 80000]);
        }
        $this->actingAs($staff, 'staff');
        $this->get(route('staff.banve.index', ['ngay' => '2026-10-28']))->assertOk()
            ->assertSee('Phim chi nhánh 0')->assertDontSee('Phim chi nhánh 1')->assertSee('Còn 1 ghế')
            ->assertSee('css/admin.css')->assertSee('css/seller.css');
        $this->get(route('staff.banve.chonghe', ['suatChieu' => $shows[0]->id, 'modal' => 1]))->assertOk()
            ->assertSee('seller-booking-frame')->assertSee('name="ghe_ids[]"', false)
            ->assertSee('Thông tin khách hàng')->assertSee('Combo bắp nước')->assertSee('Tạo đơn cho thu ngân')
            ->assertDontSee('<header class="topbar">', false);
        $this->get(route('staff.banve.chonghe', ['suatChieu' => $shows[1]->id, 'modal' => 1]))->assertForbidden();
        $this->get(route('staff.banve.index', ['tab' => 'da_tao']))->assertOk()->assertSee('Chưa có đơn phù hợp.');
        $this->get(route('staff.banve.index', ['ngay' => '2026-10-28', 'q' => 'Không có']))->assertOk()
            ->assertSee('Chưa có suất chiếu phù hợp');
        $this->postJson(route('staff.banve.luu', $shows[0]), [])->assertUnprocessable()->assertJsonValidationErrors('ghe_ids');
        $seatId = Ghe::where('phong_chieu_id', $shows[0]->phong_chieu_id)->value('id');
        $created = $this->postJson(route('staff.banve.luu', $shows[0]), ['ghe_ids' => [$seatId]])
            ->assertCreated()->assertJsonStructure(['receipt_url', 'message']);
        $this->get($created->json('receipt_url'))->assertOk()->assertSee('Phiếu thanh toán tại quầy')
            ->assertSee('Chờ thu ngân')->assertDontSee('<header class="topbar">', false);
        $this->postJson(route('staff.banve.luu', $shows[0]), ['ghe_ids' => [$seatId]])
            ->assertUnprocessable()->assertJsonStructure(['errors']);
        $this->assertDatabaseCount('ve', 1);
        $ticket = \App\Models\Ve::firstOrFail();
        $this->post(route('staff.banve.huy', $ticket), [], ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertRedirect(route('staff.banve.index', ['tab' => 'da_tao', 'trang_thai' => 'da_huy']));
        $this->assertDatabaseHas('ve', ['id' => $ticket->id, 'trang_thai' => 'da_huy']);
    }
}
