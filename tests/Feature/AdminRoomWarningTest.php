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

class AdminRoomWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_changed_room_is_reported_and_unchanged_legacy_rooms_are_preserved(): void
    {
        $admin = NhanVien::create(['ho_ten' => 'Admin', 'email' => 'admin@example.test', 'password' => bcrypt('password'),
            'vai_tro' => 'admin', 'trang_thai' => 'dang_lam']);
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'Rạp thử', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $movie = Phim::create(['ten_phim' => 'Phim thử', 'the_loai' => 'Hành động', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $rooms = [];
        foreach (range(1, 3) as $number) {
            $room = PhongChieu::create(['chi_nhanh_id' => $branch->id, 'ten_phong' => 'Phòng ' . $number,
                'suc_chua' => 99, 'trang_thai' => 'hoat_dong',
                'so_do_ghe' => $number === 2 ? [[['loai_ghe' => 'thuong', 'legacy_metadata' => 'ignored']]] : null]);
            Ghe::create(['phong_chieu_id' => $room->id, 'ky_hieu_ghe' => 'A1', 'loai_ghe' => 'vip', 'gia_them' => 20000]);
            SuatChieu::create(['phim_id' => $movie->id, 'phong_chieu_id' => $room->id,
                'ngay_chieu' => now()->addDay()->toDateString(), 'gio_bat_dau' => '19:00:00', 'gio_ket_thuc' => '21:00:00', 'gia_ve_goc' => 80000]);
            $rooms[] = $room;
        }
        $this->actingAs($admin, 'staff');
        $html = $this->get(route('admin.chinhanh.edit', $branch))->assertOk()->getContent();
        preg_match('/id="phongs-json" value="([^"]*)"/', $html, $matches);
        $layouts = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
        $data = ['ten_chi_nhanh' => $branch->ten_chi_nhanh, 'dia_chi' => $branch->dia_chi,
            'trang_thai' => 'hoat_dong', 'phongs_json' => json_encode($layouts)];
        $this->put(route('admin.chinhanh.update', $branch), $data)->assertSessionHasNoErrors()
            ->assertSessionMissing('canhBaoPhong')->assertSessionHas('thongbao');

        $layouts[0]['so_do_ghe'][] = [['loai_ghe' => 'thuong']];
        $data['phongs_json'] = json_encode($layouts);
        $this->put(route('admin.chinhanh.update', $branch), $data)->assertSessionHasNoErrors()
            ->assertSessionHas('canhBaoPhong', fn ($warnings) => count($warnings) === 1 && $warnings[0]['phong'] === 'Phòng 1');
        foreach ($rooms as $room) {
            $this->assertSame($room->so_do_ghe, $room->fresh()->so_do_ghe);
            $this->assertEquals(99, $room->fresh()->suc_chua);
            $this->assertSame('vip', $room->ghes()->first()->loai_ghe);
        }
    }
}
