<?php

namespace Tests\Feature;

use App\Models\HangKhachHang;
use App\Models\NhanVien;
use App\Models\User;
use App\Models\VeGiamGia;
use App\Services\GiamGiaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherDoiTuongTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_targeted_voucher(): void
    {
        $this->actingAs($this->admin(), 'staff');
        $rank = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();

        $this->get(route('admin.magiamgia.create'))->assertOk()
            ->assertSee('Đối tượng áp dụng')->assertSee('Hạng Vàng');

        $this->post(route('admin.magiamgia.store'), $this->data($rank->id))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.magiamgia.index'));
        $voucher = VeGiamGia::where('ma_giam_gia', 'RIENGVANG')->firstOrFail();
        $this->assertSame($rank->id, $voucher->hang_khach_hang_id);

        $this->get(route('admin.magiamgia.edit', $voucher))->assertOk()
            ->assertSee('Hạng Vàng');
        $this->get(route('admin.magiamgia.index'))->assertOk()
            ->assertSee('Đối tượng')->assertSee('Hạng Vàng');

        $this->put(route('admin.magiamgia.update', $voucher), $this->data(null))
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($voucher->fresh()->hang_khach_hang_id);
    }

    public function test_admin_cannot_target_a_nonexistent_rank(): void
    {
        $this->actingAs($this->admin(), 'staff')
            ->post(route('admin.magiamgia.store'), $this->data(999999))
            ->assertSessionHasErrors('hang_khach_hang_id');

        $this->assertDatabaseMissing('ve_giam_gia', ['ma_giam_gia' => 'RIENGVANG']);
    }

    public function test_non_admin_cannot_manage_voucher_targets(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.magiamgia.store'), $this->data(null))
            ->assertRedirect(route('staff.login'));
        $this->assertDatabaseMissing('ve_giam_gia', ['ma_giam_gia' => 'RIENGVANG']);
    }

    public function test_cashier_cannot_change_voucher_targets(): void
    {
        $staff = $this->admin();
        $staff->update(['vai_tro' => 'thu_ngan']);
        $this->actingAs($staff, 'staff')
            ->post(route('admin.magiamgia.store'), $this->data(null))
            ->assertForbidden();
    }

    public function test_matching_rank_can_use_targeted_voucher(): void
    {
        $rank = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        VeGiamGia::create($this->data($rank->id));
        $customer = User::factory()->create(['tong_tien_da_chi' => 1500000]);

        $result = app(GiamGiaService::class)->tinhTongGiamGia($customer, ' riengvang ', 200000);

        $this->assertNull($result['loi']);
        $this->assertSame(20000, $result['voucher']['tien_giam']);
    }

    public function test_other_ranks_including_higher_ranks_cannot_use_targeted_voucher(): void
    {
        $rank = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        VeGiamGia::create($this->data($rank->id));

        foreach ([0, 600000, 6000000] as $spent) {
            $customer = User::factory()->create(['tong_tien_da_chi' => $spent]);
            $result = app(GiamGiaService::class)->tinhTongGiamGia($customer, 'RIENGVANG', 200000);
            $this->assertNotNull($result['loi']);
            $this->assertSame(0, $result['voucher']['tien_giam']);
        }
    }

    public function test_guest_cannot_use_targeted_voucher(): void
    {
        $rank = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        VeGiamGia::create($this->data($rank->id));

        $result = app(GiamGiaService::class)->tinhTongGiamGia(null, 'RIENGVANG', 200000);

        $this->assertNotNull($result['loi']);
        $this->assertSame(0, $result['voucher']['tien_giam']);
    }

    public function test_unrestricted_voucher_still_works_for_guests_and_members(): void
    {
        VeGiamGia::create($this->data(null));
        foreach ([null, User::factory()->create()] as $customer) {
            $result = app(GiamGiaService::class)->tinhTongGiamGia($customer, 'RIENGVANG', 200000);
            $this->assertNull($result['loi']);
            $this->assertSame(20000, $result['voucher']['tien_giam']);
        }
    }

    public function test_rank_referenced_by_a_voucher_cannot_be_deleted(): void
    {
        $rank = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        VeGiamGia::create($this->data($rank->id));

        $this->actingAs($this->admin(), 'staff')
            ->delete(route('admin.hang.destroy', $rank))
            ->assertSessionHasErrors('loi');
        $this->assertDatabaseHas('hang_khach_hang', ['id' => $rank->id]);
    }

    private function data(?int $rankId): array
    {
        return [
            'ma_giam_gia' => 'RIENGVANG',
            'ten_chuong_trinh' => 'Ưu đãi hạng Vàng',
            'loai_giam' => 'phan_tram',
            'gia_tri_giam' => 10,
            'don_hang_toi_thieu' => 100000,
            'dang_hoat_dong' => true,
            'hang_khach_hang_id' => $rankId,
            'doi_tuong' => $rankId === null ? 'tat_ca' : 'hang_thanh_vien',
        ];
    }

    public function test_customer_groups_are_disjoint_and_suggestions_match_server_eligibility(): void
    {
        $member = User::factory()->create(['tong_tien_da_chi' => 1500000]);
        $gold = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        $contexts = [
            [null, 'online', ['tat_ca', 'khach_vang_lai']],
            [null, 'truc_tiep', ['tat_ca', 'khach_tai_quay']],
            [$member, 'online', ['tat_ca', 'co_tai_khoan', 'hang_thanh_vien']],
            [$member, 'truc_tiep', ['tat_ca', 'co_tai_khoan', 'hang_thanh_vien']],
        ];

        foreach (array_keys(VeGiamGia::DOI_TUONG) as $target) {
            $voucher = VeGiamGia::create(array_merge($this->data(null), [
                'ma_giam_gia' => strtoupper($target),
                'doi_tuong' => $target,
                'hang_khach_hang_id' => $target === 'hang_thanh_vien' ? $gold->id : null,
            ]));
            foreach ($contexts as [$customer, $channel, $allowed]) {
                $eligible = in_array($target, $allowed, true);
                $result = app(GiamGiaService::class)->tinhTongGiamGia($customer, $voucher->ma_giam_gia, 200000, $channel);
                $this->assertSame($eligible, $result['loi'] === null, $target.' / '.$channel);
                $this->assertSame($eligible ? 20000 : 0, $result['voucher']['tien_giam']);
                $this->assertSame($eligible, VeGiamGia::whereKey($voucher->id)->choKhachHang($customer, $channel)->exists());
            }
        }
    }

    public function test_admin_can_save_each_customer_group_and_clears_unused_rank(): void
    {
        $this->actingAs($this->admin(), 'staff');
        $gold = HangKhachHang::where('ma_hang', 'vang')->firstOrFail();
        foreach (['khach_vang_lai', 'khach_tai_quay', 'co_tai_khoan'] as $target) {
            $this->post(route('admin.magiamgia.store'), array_merge($this->data($gold->id), [
                'ma_giam_gia' => strtoupper($target),
                'doi_tuong' => $target,
            ]))->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('ve_giam_gia', [
                'ma_giam_gia' => strtoupper($target),
                'doi_tuong' => $target,
                'hang_khach_hang_id' => null,
            ]);
        }
    }

    public function test_rank_is_required_only_when_targeting_a_rank_and_unknown_target_is_rejected(): void
    {
        $this->actingAs($this->admin(), 'staff');
        $this->post(route('admin.magiamgia.store'), array_merge($this->data(null), ['doi_tuong' => 'hang_thanh_vien']))
            ->assertSessionHasErrors('hang_khach_hang_id');
        $this->post(route('admin.magiamgia.store'), array_merge($this->data(null), ['doi_tuong' => 'invalid']))
            ->assertSessionHasErrors('doi_tuong');
        $this->assertDatabaseMissing('ve_giam_gia', ['ma_giam_gia' => 'RIENGVANG']);
    }

    private function admin(): NhanVien
    {
        return NhanVien::create([
            'ho_ten' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'vai_tro' => 'admin',
            'trang_thai' => 'dang_lam',
        ]);
    }
}
