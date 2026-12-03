<?php

namespace Tests\Feature;

use App\Models\{ChiNhanh, ComboDichVu, Ghe, HoanTienTaiQuay, HoanTienVe, NhanVien, PhanCa, Phim, PhongChieu, SuatChieu, User, Ve, VeCombo};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounterRefundTest extends TestCase
{
    use RefreshDatabase;
    private ChiNhanh $branch;
    private SuatChieu $show;
    private NhanVien $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
        $this->branch = ChiNhanh::create(['ten_chi_nhanh' => 'Refund test', 'dia_chi' => 'Test', 'trang_thai' => 'hoat_dong']);
        $room = PhongChieu::create(['chi_nhanh_id' => $this->branch->id, 'ten_phong' => 'Phòng 1', 'suc_chua' => 20, 'trang_thai' => 'hoat_dong']);
        $movie = Phim::create(['ten_phim' => 'Refund movie', 'the_loai' => 'Test', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $this->show = SuatChieu::create(['phim_id' => $movie->id, 'phong_chieu_id' => $room->id, 'ngay_chieu' => today()->toDateString(), 'gio_bat_dau' => '10:30', 'gio_ket_thuc' => '12:30', 'gia_ve_goc' => 90000, 'gia_ve_doi' => 180000]);
        $this->cashier = $this->staff('thu_ngan');
        $this->actingAs($this->cashier, 'staff');
    }

    private function staff(string $role): NhanVien
    {
        $person = NhanVien::create(['chi_nhanh_id' => $this->branch->id, 'ho_ten' => $role, 'email' => uniqid().'@test.local', 'password' => bcrypt('test'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
        PhanCa::create(['chi_nhanh_id' => $this->branch->id, 'nhan_vien_id' => $person->id, 'ngay_lam' => today()->toDateString(), 'gio_bat_dau' => '08:00', 'gio_ket_thuc' => '23:00', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now()]);
        return $person;
    }

    private function order(bool $combo = false, ?User $user = null): array
    {
        $order = 'ORDER-'.uniqid(); $tickets = [];
        for ($i = 0; $i < 2; $i++) {
            $seat = Ghe::create(['phong_chieu_id' => $this->show->phong_chieu_id, 'ky_hieu_ghe' => 'A'.(Ghe::count() + 1), 'loai_ghe' => 'thuong']);
            $tickets[] = Ve::create(['user_id' => $user?->id, 'suat_chieu_id' => $this->show->id, 'ghe_id' => $seat->id,
                'ma_ve' => strtoupper('QR-'.uniqid()), 'ma_dat_ve' => $order, 'tong_tien' => $combo && $i === 0 ? 115000 : 90000,
                'trang_thai' => 'da_thanh_toan', 'nguon_dat' => 'truc_tiep', 'khach_ten' => 'Khách hoàn test',
                'thu_boi_id' => $this->cashier->id, 'thu_luc' => now(), 'bill_ngay_giao_dich' => now(), 'da_soat_ve' => false]);
        }
        if ($combo) {
            $item = ComboDichVu::create(['ten_combo' => 'Nước test', 'gia' => 25000, 'con_ban' => true]);
            VeCombo::create(['ve_id' => $tickets[0]->id, 'combo_dich_vu_id' => $item->id, 'so_luong' => 1, 'don_gia' => 25000]);
        }
        return $tickets;
    }

    private function refund(Ve $root, array $ids, array $extra = [])
    {
        return $this->postJson(route('staff.thungan.hoantien', $root), array_merge(['ve_ids' => $ids, 'ly_do' => 'Khách không còn nhu cầu xem', 'da_tra_tien' => 1], $extra));
    }

    public function test_partial_refund_preserves_original_payment_reverses_loyalty_and_invalidates_only_selected_qr(): void
    {
        $user = User::factory()->create(['tong_tien_da_chi' => 205000, 'diem_tich_luy' => 205000]);
        [$first, $second] = $this->order(true, $user);
        $service = $this->staff('nhan_vien_dich_vu'); $usher = $this->staff('nhan_vien_soat_ve');
        $this->refund($first, [$first->id], ['so_tien' => 999999999])->assertRedirect(route('staff.thungan.chitiet', $first));
        $this->assertSame('da_huy', $first->fresh()->trang_thai);
        $this->assertSame(115000, (int) $first->fresh()->tong_tien);
        $this->assertNotNull($first->fresh()->thu_luc);
        $this->assertSame(115000, (int) HoanTienTaiQuay::sole()->so_tien);
        $this->assertSame(1, HoanTienVe::count());
        $this->assertSame('da_thanh_toan', $second->fresh()->trang_thai);
        $this->assertSame(90000, (int) $user->fresh()->tong_tien_da_chi);
        $this->assertSame(90000, (int) $user->fresh()->diem_tich_luy);
        $this->get(route('staff.thungan.index', ['tab' => 'da_hoan']))->assertOk()->assertSee('Hoàn một phần');
        $this->get(route('staff.thungan.index', ['q' => $first->ma_ve]))->assertRedirect(route('staff.thungan.chitiet', $first));
        $this->get(route('staff.thungan.inve', $first))->assertOk()->assertDontSee($first->ma_ve)->assertSee($second->ma_ve);
        $this->get(route('staff.thungan.chitiet', $first))->assertOk()->assertSee('Lịch sử hoàn tiền tại quầy')->assertSee(HoanTienTaiQuay::sole()->ma_phieu);
        $this->actingAs($usher, 'staff')->postJson(route('staff.soatve.quet'), ['ma_ve' => $first->ma_ve])->assertUnprocessable();
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $second->ma_ve])->assertOk();
        $line = VeCombo::firstOrFail();
        $this->actingAs($service, 'staff')->patch(route('staff.dichvu.giao', $line))->assertSessionHasErrors();
        $this->assertFalse((bool) $line->fresh()->da_giao);
    }

    public function test_duplicate_refund_is_rejected_and_does_not_repeat_money_points_or_history(): void
    {
        $user = User::factory()->create(['tong_tien_da_chi' => 180000, 'diem_tich_luy' => 180000]);
        [$first, $second] = $this->order(false, $user);
        $this->refund($first, [$first->id, $second->id])->assertRedirect();
        $this->refund($first, [$first->id])->assertUnprocessable();
        $this->assertSame(1, HoanTienTaiQuay::count());
        $this->assertSame(2, HoanTienVe::count());
        $this->assertSame(0, (int) $user->fresh()->tong_tien_da_chi);
        $this->assertSame(0, (int) $user->fresh()->diem_tich_luy);
        $this->get(route('staff.thungan.inve', $first))->assertRedirect();
    }

    public function test_unpaid_cancelled_online_entered_and_started_show_are_not_refundable(): void
    {
        [$first] = $this->order();
        foreach (['cho_thanh_toan', 'da_huy'] as $state) {
            $first->update(['trang_thai' => $state]);
            $this->refund($first, [$first->id])->assertUnprocessable();
        }
        $first->update(['trang_thai' => 'da_thanh_toan', 'nguon_dat' => 'online']);
        $this->refund($first, [$first->id])->assertUnprocessable();
        $first->update(['nguon_dat' => 'truc_tiep', 'da_soat_ve' => true, 'soat_luc' => now()]);
        $this->refund($first, [$first->id])->assertUnprocessable();
        $first->update(['da_soat_ve' => false, 'soat_luc' => null]);
        $this->travelTo(now()->setTime(10, 30));
        $this->refund($first, [$first->id])->assertUnprocessable();
        $this->assertSame(0, HoanTienTaiQuay::count());
    }

    public function test_delivered_combo_and_mixed_ineligible_selection_roll_back_the_entire_refund(): void
    {
        [$first, $second] = $this->order(true);
        VeCombo::query()->update(['da_giao' => true, 'thoi_gian_giao' => now()]);
        $this->refund($first, [$second->id, $first->id])->assertUnprocessable();
        $this->assertSame('da_thanh_toan', $second->fresh()->trang_thai);
        $this->assertSame(0, HoanTienTaiQuay::count());
        $this->refund($first, [$second->id])->assertRedirect(); // Independent seat without a consumed combo can still be refunded.
        $this->assertSame('da_thanh_toan', $first->fresh()->trang_thai);
    }

    public function test_foreign_ticket_other_order_wrong_role_and_outside_shift_are_forbidden(): void
    {
        [$first] = $this->order(); [$unrelated] = $this->order();
        $this->refund($first, [$unrelated->id])->assertUnprocessable();
        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Foreign', 'dia_chi' => 'Test', 'trang_thai' => 'hoat_dong']);
        $this->cashier->update(['chi_nhanh_id' => $other->id]);
        $this->refund($first, [$first->id])->assertForbidden();
        $this->cashier->update(['chi_nhanh_id' => $this->branch->id]);
        $this->cashier->phanCas()->update(['ket_thuc_thuc_te' => now()]);
        $this->refund($first, [$first->id])->assertForbidden();
        $this->actingAs($this->staff('nhan_vien_ban_ve'), 'staff');
        $this->refund($first, [$first->id])->assertForbidden();
        $this->assertSame(0, HoanTienTaiQuay::count());
    }

    public function test_reason_and_returned_cash_confirmation_are_required_and_empty_duplicate_ids_rejected(): void
    {
        [$first] = $this->order();
        $this->refund($first, [$first->id], ['ly_do' => '', 'da_tra_tien' => 0])->assertUnprocessable()->assertJsonValidationErrors(['ly_do', 'da_tra_tien']);
        $this->refund($first, [])->assertUnprocessable();
        $this->refund($first, [$first->id, $first->id])->assertUnprocessable();
        $this->assertSame(0, HoanTienTaiQuay::count());
    }

    public function test_cashier_totals_keep_gross_collections_and_show_refunds_on_the_return_date(): void
    {
        [$first, $second] = $this->order();
        $this->refund($first, [$first->id])->assertRedirect();
        $this->get(route('staff.thungan.index'))->assertOk()->assertViewHas('thongKeCaNhan', fn ($stats) =>
            $stats['tien_da_thu'] === 180000 && $stats['tien_da_hoan'] === 90000 && $stats['tien_thuan'] === 90000 && $stats['so_ve'] === 2);
        $this->get(route('staff.thungan.index', ['tab' => 'tat_ca']))->assertOk()->assertSee($first->ma_dat_ve);
    }

    public function test_refund_notification_failure_rolls_back_receipt_cancellation_and_points(): void
    {
        $user = User::factory()->create(['tong_tien_da_chi' => 205000, 'diem_tich_luy' => 205000]);
        [$first] = $this->order(true, $user);
        $this->staff('nhan_vien_dich_vu');
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function () { throw new \RuntimeException('Refund notification failed'); });
        try {
            app(\App\Services\HoanTienTaiQuayService::class)->hoan($first, [$first->id], 'Khách đổi ý');
            $this->fail('Expected rollback');
        } catch (\RuntimeException $error) { $this->assertSame('Refund notification failed', $error->getMessage()); }
        $this->assertSame('da_thanh_toan', $first->fresh()->trang_thai);
        $this->assertSame(205000, (int) $user->fresh()->tong_tien_da_chi);
        $this->assertSame(0, HoanTienTaiQuay::count());
        $this->assertSame(0, HoanTienVe::count());
    }

    public function test_actual_discounted_amount_is_refunded_and_second_cashier_records_own_cash_out(): void
    {
        [$first, $second] = $this->order();
        $first->update(['tong_tien' => 45000]); // Actual amount after discount, rather than the 90,000 list price.
        $otherCashier = $this->staff('thu_ngan');
        $this->actingAs($otherCashier, 'staff');
        $this->refund($first, [$first->id])->assertRedirect();
        $this->assertSame(45000, (int) HoanTienTaiQuay::sole()->so_tien);
        $this->get(route('staff.thungan.index'))->assertOk()->assertViewHas('thongKeCaNhan', fn ($stats) =>
            $stats['tien_da_thu'] === 0 && $stats['tien_da_hoan'] === 45000 && $stats['tien_thuan'] === -45000);
        $this->actingAs($this->cashier, 'staff')->get(route('staff.thungan.index'))->assertOk()
            ->assertViewHas('soDonDaThu', 1)->assertViewHas('soDonDaTao', 1)
            ->assertViewHas('thongKeCaNhan', fn ($stats) => $stats['tien_da_thu'] === 135000 && $stats['tien_da_hoan'] === 0);
    }

    public function test_refund_today_of_yesterdays_collection_does_not_rewrite_yesterdays_gross_total(): void
    {
        [$first, $second] = $this->order();
        Ve::whereIn('id', [$first->id, $second->id])->update(['thu_luc' => now()->subDay(), 'bill_ngay_giao_dich' => now()->subDay()]);
        $this->refund($first, [$first->id])->assertRedirect();
        $this->get(route('staff.thungan.index'))->assertOk()->assertViewHas('thongKeCaNhan', fn ($stats) =>
            $stats['tien_da_thu'] === 0 && $stats['tien_da_hoan'] === 90000 && $stats['tien_thuan'] === -90000);
        $this->get(route('staff.thungan.index', ['ngay_thong_ke' => today()->subDay()->toDateString()]))->assertOk()
            ->assertViewHas('thongKeCaNhan', fn ($stats) => $stats['tien_da_thu'] === 180000 && $stats['tien_da_hoan'] === 0);
    }
}
