<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\ComboDichVu;
use App\Models\Ghe;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\VeCombo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchStaffWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $branch;
    private SuatChieu $show;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 11, 8)->setTime(10, 0));
        $this->branch = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh kiểm thử', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $room = PhongChieu::create(['chi_nhanh_id' => $this->branch->id, 'ten_phong' => 'Phòng thử', 'suc_chua' => 10, 'trang_thai' => 'hoat_dong']);
        $movie = Phim::create(['ten_phim' => 'Phim kiểm thử', 'the_loai' => 'Test', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $this->show = SuatChieu::create(['phim_id' => $movie->id, 'phong_chieu_id' => $room->id, 'ngay_chieu' => today()->toDateString(),
            'gio_bat_dau' => '10:30', 'gio_ket_thuc' => '12:30', 'gia_ve_goc' => 90000, 'gia_ve_doi' => 180000]);
    }

    public function test_counter_order_passes_from_seller_to_cashier_service_and_usher_without_duplicate_processing(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $service = $this->employee('nhan_vien_dich_vu');
        $usher = $this->employee('nhan_vien_soat_ve');
        $seatA = $this->seat('A1');
        $seatB = $this->seat('A2');
        $combo = ComboDichVu::create(['ten_combo' => 'Bắp + nước', 'gia' => 65000, 'con_ban' => true]);
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$seatA->id, $seatB->id], 'combo_so_luong' => [$combo->id => 1],
        ])->assertCreated()->assertJsonStructure(['receipt_url']);
        $tickets = Ve::orderBy('id')->get();
        $first = $tickets->first();
        $this->assertCount(2, $tickets);
        $this->assertSame(1, $tickets->pluck('ma_dat_ve')->unique()->count());
        $this->assertSame(245000, (int) $tickets->sum('tong_tien'));
        $this->assertSame(2, $tickets->where('trang_thai', 'cho_thanh_toan')->count());
        $this->assertSame($seller->id, $first->ban_boi_id);
        $line = VeCombo::firstOrFail();
        // Unpaid tickets and combos must not pass their operational checkpoints.
        $this->actingAs($usher, 'staff')->post(route('staff.soatve.xacnhan', $first))->assertSessionHasErrors();
        $this->assertFalse($first->fresh()->da_soat_ve);
        $this->actingAs($service, 'staff')->patch(route('staff.dichvu.giao', $line))->assertSessionHasErrors();
        $this->assertFalse((bool) $line->fresh()->da_giao);

        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $first))
            ->assertRedirect(route('staff.thungan.chitiet', $first))
            ->assertSessionHas('in_ve_tu_dong', true);
        $this->assertSame(2, Ve::where('trang_thai', 'da_thanh_toan')->where('thu_boi_id', $cashier->id)->count());
        $detail = $this->get(route('staff.thungan.chitiet', $first))->assertOk()
            ->assertSee('id="ve-da-thanh-toan"', false)->assertSee($first->ma_ve)->assertSee($tickets->last()->ma_ve)
            ->assertSee('window.print()', false);
        $this->assertSame(2, substr_count($detail->getContent(), 'class="qr-box"'));
        $this->get(route('staff.thungan.inve', $first))->assertOk()->assertSee($first->ma_ve)->assertSee($tickets->last()->ma_ve);
        $this->actingAs($usher, 'staff')->get(route('staff.soat_ve', ['ma_ve' => $first->ma_dat_ve]))
            ->assertOk()->assertSee('không phải vé vào rạp');

        $this->actingAs($service, 'staff')->patch(route('staff.dichvu.giao', $line))->assertRedirect();
        $this->assertTrue((bool) $line->fresh()->da_giao);
        $this->assertSame($service->id, $line->fresh()->giao_boi_id);
        $deliveryTime = (string) $line->fresh()->thoi_gian_giao;
        $this->patch(route('staff.dichvu.giao', $line))->assertSessionHasErrors();
        $this->assertSame($deliveryTime, (string) $line->fresh()->thoi_gian_giao);

        $this->actingAs($usher, 'staff')->post(route('staff.soatve.xacnhan', $first))->assertRedirect();
        $this->assertTrue($first->fresh()->da_soat_ve);
        $this->assertSame($usher->id, $first->fresh()->soat_boi_id);
        $scanTime = (string) $first->fresh()->soat_luc;
        $this->post(route('staff.soatve.xacnhan', $first))->assertSessionHasErrors();
        $this->assertSame($scanTime, (string) $first->fresh()->soat_luc);
        $this->assertSame(1, Ve::where('da_soat_ve', true)->count());
        $this->assertSame(245000, (int) Ve::sum('tong_tien'));
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $first))->assertSessionHasErrors();
        $this->assertSame(245000, (int) Ve::sum('tong_tien'));
    }

    public function test_usher_rejects_unpaid_cancelled_early_expired_and_foreign_tickets(): void
    {
        $usher = $this->employee('nhan_vien_soat_ve');
        $ticket = Ve::create(['suat_chieu_id' => $this->show->id, 'ghe_id' => $this->seat('A1')->id,
            'ma_ve' => 'TEST-SCAN-1', 'tong_tien' => 90000, 'trang_thai' => 'cho_thanh_toan', 'nguon_dat' => 'truc_tiep', 'da_soat_ve' => false]);
        $this->actingAs($usher, 'staff');
        foreach (['cho_thanh_toan', 'da_huy'] as $status) {
            $ticket->update(['trang_thai' => $status]);
            $this->post(route('staff.soatve.xacnhan', $ticket))->assertSessionHasErrors();
            $this->assertFalse($ticket->fresh()->da_soat_ve);
        }
        $ticket->update(['trang_thai' => 'da_thanh_toan']);
        $this->show->update(['gio_bat_dau' => '11:30', 'gio_ket_thuc' => '13:30']);
        $this->post(route('staff.soatve.xacnhan', $ticket))->assertSessionHasErrors();
        $this->assertFalse($ticket->fresh()->da_soat_ve);
        $this->show->update(['gio_bat_dau' => '07:00', 'gio_ket_thuc' => '09:00']);
        $this->post(route('staff.soatve.xacnhan', $ticket))->assertSessionHasErrors();
        $this->assertFalse($ticket->fresh()->da_soat_ve);

        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh khác', 'dia_chi' => 'Khác', 'trang_thai' => 'hoat_dong']);
        $room = PhongChieu::create(['chi_nhanh_id' => $other->id, 'ten_phong' => 'Phòng khác', 'suc_chua' => 10, 'trang_thai' => 'hoat_dong']);
        $this->show->update(['phong_chieu_id' => $room->id, 'gio_bat_dau' => '10:30', 'gio_ket_thuc' => '12:30']);
        $this->post(route('staff.soatve.xacnhan', $ticket))->assertForbidden();
        $this->assertFalse($ticket->fresh()->da_soat_ve);
    }

    public function test_clock_out_blocks_scanning_even_a_paid_ticket_within_entry_window(): void
    {
        $usher = $this->employee('nhan_vien_soat_ve');
        $ticket = Ve::create(['suat_chieu_id' => $this->show->id, 'ghe_id' => $this->seat('A1')->id,
            'ma_ve' => 'TEST-SCAN-2', 'tong_tien' => 90000, 'trang_thai' => 'da_thanh_toan', 'nguon_dat' => 'truc_tiep', 'da_soat_ve' => false]);
        $shift = $usher->phanCas()->firstOrFail();
        $this->actingAs($usher, 'staff')->postJson(route('staff.ca.ghinhan', $shift), ['thao_tac' => 'ket_thuc'])->assertOk();
        $this->postJson(route('staff.soatve.xacnhan', $ticket))->assertForbidden()->assertJsonValidationErrors('ca_lam');
        $this->assertFalse($ticket->fresh()->da_soat_ve);
    }

    public function test_counter_receipt_keeps_order_qr_outside_screen_only_content_and_cashier_can_look_it_up(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id],
        ])->assertCreated();
        $ticket = Ve::firstOrFail();
        foreach ([[], ['modal' => 1]] as $query) {
            $html = $this->get(route('staff.banve.chitiet', ['ve' => $ticket, ...$query]))->assertOk()->getContent();
            $previous = libxml_use_internal_errors(true);
            try {
                $document = new \DOMDocument();
                $document->loadHTML('<?xml encoding="UTF-8">'.$html);
                $xpath = new \DOMXPath($document);
                $this->assertSame(1, $xpath->query('//*[@data-order-qr]/*[local-name()="svg"]')->length);
                $this->assertSame(0, $xpath->query('//*[@data-order-qr]/ancestor::*[contains(concat(" ", normalize-space(@class), " "), " screen-only ")]')->length);
                $qr = $xpath->query('//*[@data-order-qr]')->item(0);
                $this->assertStringContainsString($ticket->ma_dat_ve, $qr->getAttribute('aria-label'));
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }
        $this->actingAs($cashier, 'staff')->get(route('staff.thungan.index', ['q' => $ticket->ma_dat_ve]))
            ->assertRedirect(route('staff.thungan.chitiet', $ticket));
        $this->get(route('staff.thungan.chitiet', $ticket))->assertOk()->assertDontSee('id="ve-da-thanh-toan"', false);
        $this->assertSame('cho_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_named_counter_order_appears_in_service_only_after_payment_and_lookup_collects_all_seats(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $service = $this->employee('nhan_vien_dich_vu');
        $combo = ComboDichVu::create(['ten_combo' => 'Combo tên khách', 'gia' => 65000, 'con_ban' => true]);
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id, $this->seat('A2')->id],
            'ten_khach_hang' => '  Minh nhận đồ  ', 'combo_so_luong' => [$combo->id => 2],
        ])->assertCreated();
        $tickets = Ve::orderBy('id')->get();
        $first = $tickets->first();
        foreach ($tickets as $ticket) {
            $this->assertSame('Minh nhận đồ', $ticket->khach_ten);
            $this->assertSame('Minh nhận đồ', $ticket->bill_ten_khach);
        }
        $this->get(route('staff.banve.chitiet', $first))->assertOk()->assertSee('Minh nhận đồ');
        $this->actingAs($service, 'staff')->get(route('staff.dich_vu'))->assertOk()->assertDontSee('Minh nhận đồ');
        $this->get(route('staff.dichvu.tracuu', ['ma_ve' => $first->ma_dat_ve]))->assertOk()->assertViewHas('ve', null);
        $this->actingAs($cashier, 'staff')->get(route('staff.thungan.chitiet', $first))->assertOk()->assertSee('Minh nhận đồ');
        $this->post(route('staff.thungan.xacnhan', $first))->assertRedirect(route('staff.thungan.chitiet', $first));
        $this->assertSame('Minh nhận đồ', $first->fresh()->khach_ten);
        $this->assertSame('Minh nhận đồ', $first->fresh()->bill_ten_khach);
        // Include a second seat's combo to cover orders where combos are attached to multiple tickets.
        $secondCombo = ComboDichVu::create(['ten_combo' => 'Nước ghế thứ hai', 'gia' => 25000, 'con_ban' => true]);
        VeCombo::create(['ve_id' => $tickets->last()->id, 'combo_dich_vu_id' => $secondCombo->id, 'so_luong' => 1, 'don_gia' => 25000]);
        $this->actingAs($service, 'staff')->get(route('staff.dich_vu'))->assertOk()->assertDontSee('Minh nhận đồ')->assertSee($first->ma_dat_ve);
        $this->get(route('staff.dichvu.tracuu', ['ma_ve' => $first->ma_dat_ve]))->assertOk()
            ->assertSee('Minh nhận đồ')->assertSee('Combo tên khách')->assertSee('Nước ghế thứ hai')->assertSee('In phiếu chuẩn bị')
            ->assertViewHas('veList', fn ($list) => $list->count() === 2);
        $lines = VeCombo::all();
        $this->patch(route('staff.dichvu.chuanbi', $lines->first()), ['trang_thai' => 'thieu_mon'])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('staff.dich_vu', ['trang_thai' => 'thieu_mon']))->assertOk()->assertSee('Combo tên khách')->assertDontSee('Nước ghế thứ hai');
        $urlGiao = route('staff.dichvu.giaonhieu', $first);
        $this->postJson($urlGiao, ['combo' => [$lines->first()->id, $lines->last()->id + 999]])->assertUnprocessable();
        $this->assertSame(0, VeCombo::where('da_giao', true)->count());
        $this->post($urlGiao, ['combo' => $lines->modelKeys()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, VeCombo::where('da_giao', true)->where('giao_boi_id', $service->id)->count());
        $this->patchJson(route('staff.dichvu.chuanbi', $lines->first()), ['trang_thai' => 'dang_chuan_bi'])->assertUnprocessable();
        $this->postJson($urlGiao, ['combo' => $lines->modelKeys()])->assertUnprocessable();
    }

    public function test_counter_customer_name_is_optional_and_rejects_overlong_input_without_creating_tickets(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $seat = $this->seat('A1');
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$seat->id], 'ten_khach_hang' => str_repeat('a', 101),
        ])->assertUnprocessable()->assertJsonValidationErrors('ten_khach_hang');
        $this->assertSame(0, Ve::count());
        $this->postJson(route('staff.banve.luu', $this->show), ['ghe_ids' => [$seat->id]])->assertCreated();
        $this->assertSame('Khách tại quầy', Ve::firstOrFail()->bill_ten_khach);
    }

    public function test_pickup_name_survives_payment_without_renaming_the_registered_customer(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $customer = \App\Models\User::factory()->create(['name' => 'Chủ tài khoản', 'so_dien_thoai' => '0901234567']);
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id], 'ten_khach_hang' => 'Người nhận đồ', 'so_dien_thoai_khach' => $customer->so_dien_thoai,
        ])->assertCreated();
        $ticket = Ve::firstOrFail();
        $this->assertSame($customer->id, $ticket->user_id);
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $ticket))->assertRedirect();
        $this->assertSame('Người nhận đồ', $ticket->fresh()->khach_ten);
        $this->assertSame('Người nhận đồ', $ticket->fresh()->bill_ten_khach);
        $this->assertSame('Chủ tài khoản', $customer->fresh()->name);
    }

    public function test_gate_scan_automatically_admits_one_paid_cashier_ticket_and_updates_consistent_totals(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $usher = $this->employee('nhan_vien_soat_ve');
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id, $this->seat('A2')->id], 'ten_khach_hang' => 'Khách cửa rạp',
        ])->assertCreated();
        $tickets = Ve::orderBy('id')->get();
        $first = $tickets->first();
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $first))->assertRedirect();
        $this->actingAs($usher, 'staff')->get(route('staff.soat_ve'))->assertOk()
            ->assertViewHas('tongVeDaBan', 2)->assertViewHas('soVeChuaSoat', 2)->assertViewHas('soVeDaSoat', 0);
        $this->get(route('staff.soat_ve', ['ma_ve' => $first->ma_ve]))->assertOk();
        $this->assertFalse($first->fresh()->da_soat_ve); // GET must never admit a customer.
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => strtolower($first->ma_ve), 'suat_chieu_id' => $this->show->id])
            ->assertOk()->assertJsonPath('ticket.code', $first->ma_ve)->assertJsonPath('ticket.customer', 'Khách cửa rạp');
        $this->assertTrue($first->fresh()->da_soat_ve);
        $this->assertSame($usher->id, $first->fresh()->soat_boi_id);
        $this->assertFalse($tickets->last()->fresh()->da_soat_ve);
        $time = $first->fresh()->soat_luc->toDateTimeString();
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $first->ma_ve])->assertUnprocessable()->assertJsonValidationErrors('ma_ve');
        $this->assertSame($time, $first->fresh()->soat_luc->toDateTimeString());
        $this->get(route('staff.soat_ve', ['trang_thai' => 'da_vao']))->assertOk()
            ->assertViewHas('tongVeDaBan', 2)->assertViewHas('soVeChuaSoat', 1)->assertViewHas('soVeDaSoat', 1)
            ->assertViewHas('veDanhSach', fn ($list) => $list->count() === 1 && $list->first()->id === $first->id);
    }

    public function test_gate_scan_rejects_order_qr_unpaid_cancelled_wrong_show_and_invalid_times(): void
    {
        $usher = $this->employee('nhan_vien_soat_ve');
        $ticket = Ve::create(['suat_chieu_id' => $this->show->id, 'ghe_id' => $this->seat('A1')->id,
            'ma_ve' => 'GATE-TEST-123', 'ma_dat_ve' => 'CV-GATE-ORDER', 'tong_tien' => 90000,
            'trang_thai' => 'cho_thanh_toan', 'nguon_dat' => 'truc_tiep', 'da_soat_ve' => false]);
        $this->actingAs($usher, 'staff');
        foreach (['CV-GATE-ORDER', 'UNKNOWN-CODE', $ticket->ma_ve] as $code) {
            $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $code])->assertUnprocessable()->assertJsonValidationErrors('ma_ve');
        }
        $ticket->update(['trang_thai' => 'da_huy']);
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve])->assertUnprocessable();
        $ticket->update(['trang_thai' => 'da_thanh_toan']);
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve, 'suat_chieu_id' => $this->show->id + 1])->assertUnprocessable();
        foreach ([['11:30', '13:30'], ['07:00', '09:00']] as [$start, $end]) {
            $this->show->update(['gio_bat_dau' => $start, 'gio_ket_thuc' => $end]);
            $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve])->assertUnprocessable();
        }
        $this->show->update(['gio_bat_dau' => '10:30', 'gio_ket_thuc' => '12:30']);
        $this->show->phongChieu->update(['trang_thai' => 'bao_tri']);
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve])->assertUnprocessable();
        $this->assertFalse($ticket->fresh()->da_soat_ve);
        $this->assertNull($ticket->fresh()->soat_luc);
    }

    public function test_gate_filters_isolate_branch_and_show_date_and_include_overnight_admissions(): void
    {
        $usher = $this->employee('nhan_vien_soat_ve');
        $otherBranch = ChiNhanh::create(['ten_chi_nhanh' => 'Chi nhánh khác cửa rạp', 'dia_chi' => 'Khác', 'trang_thai' => 'hoat_dong']);
        $room = PhongChieu::create(['chi_nhanh_id' => $otherBranch->id, 'ten_phong' => 'Phòng khác', 'suc_chua' => 10, 'trang_thai' => 'hoat_dong']);
        $foreign = $this->show->replicate(); $foreign->phong_chieu_id = $room->id; $foreign->save();
        $ticket = Ve::create(['suat_chieu_id' => $foreign->id, 'ghe_id' => $this->seat('A1')->id, 'ma_ve' => 'FOREIGN-GATE',
            'tong_tien' => 90000, 'trang_thai' => 'da_thanh_toan', 'nguon_dat' => 'truc_tiep', 'da_soat_ve' => false]);
        $this->actingAs($usher, 'staff')->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve])->assertForbidden();
        $this->get(route('staff.soat_ve', ['suat_chieu_id' => $foreign->id]))->assertForbidden();
        $this->get(route('staff.soat_ve'))->assertOk()->assertViewHas('tongVeDaBan', 0)->assertDontSee('FOREIGN-GATE');
        $ticket->update(['suat_chieu_id' => $this->show->id, 'da_soat_ve' => true, 'soat_luc' => now()->addDay()->startOfDay()]);
        $this->get(route('staff.soat_ve'))->assertOk()->assertViewHas('tongVeDaBan', 1)->assertViewHas('soVeDaSoat', 1)->assertViewHas('soVeChuaSoat', 0);
        $this->show->update(['ngay_chieu' => today()->subDay()->toDateString()]);
        $this->get(route('staff.soat_ve'))->assertOk()->assertViewHas('tongVeDaBan', 0);
        $ticket->update(['suat_chieu_id' => $foreign->id, 'da_soat_ve' => false, 'soat_luc' => null]);
        $usher->phanCas()->update(['ket_thuc_thuc_te' => now()]);
        $this->postJson(route('staff.soatve.quet'), ['ma_ve' => $ticket->ma_ve])->assertForbidden();
    }

    public function test_combo_payment_notifies_only_active_service_staff_in_branch_and_credits_once_even_with_stale_other_seat(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve');
        $cashier = $this->employee('thu_ngan');
        $serviceA = $this->employee('nhan_vien_dich_vu');
        $serviceB = $this->employee('nhan_vien_dich_vu');
        $serviceB->phanCas()->update(['ket_thuc_thuc_te' => now()]); // Active staff may read it on their next shift.
        $inactive = $this->employee('nhan_vien_dich_vu');
        $inactive->update(['trang_thai' => 'da_nghi']);
        $foreign = $this->employee('nhan_vien_dich_vu');
        $other = ChiNhanh::create(['ten_chi_nhanh' => 'Khác', 'dia_chi' => 'Khác', 'trang_thai' => 'hoat_dong']);
        $foreign->update(['chi_nhanh_id' => $other->id]);
        $customer = \App\Models\User::factory()->create(['name' => 'Khách thành viên', 'so_dien_thoai' => '0909988776', 'tong_tien_da_chi' => 0, 'diem_tich_luy' => 0]);
        $combo = ComboDichVu::create(['ten_combo' => 'Combo thông báo', 'gia' => 65000, 'con_ban' => true]);
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id, $this->seat('A2')->id], 'ten_khach_hang' => 'Minh nhận combo',
            'so_dien_thoai_khach' => $customer->so_dien_thoai, 'combo_so_luong' => [$combo->id => 1],
        ])->assertCreated();
        $tickets = Ve::orderBy('id')->get(); $first = $tickets->first(); $stale = $tickets->last();
        $this->assertSame(0, $serviceA->notifications()->count());
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $first))->assertRedirect();
        $notification = $serviceA->notifications()->sole();
        $this->assertSame('combo_can_chuan_bi', $notification->data['loai']);
        $this->assertSame($first->ma_dat_ve, $notification->data['ma_dat_ve']);
        $this->assertStringContainsString('Combo thông báo × 1', $notification->data['noi_dung']);
        $this->assertStringContainsString('Minh nhận combo', $notification->data['noi_dung']);
        $this->assertSame(1, $serviceB->notifications()->count());
        $this->assertSame(0, $foreign->notifications()->count());
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(0, $cashier->notifications()->count());
        $time = $first->fresh()->thu_luc->toDateTimeString();
        app(\App\Http\Controllers\Staff\ThuNganController::class)->xacNhan($stale);
        $this->assertSame(245000, (int) $customer->fresh()->tong_tien_da_chi);
        $this->assertSame(245000, (int) $customer->fresh()->diem_tich_luy);
        $this->assertSame($time, $first->fresh()->thu_luc->toDateTimeString());
        $this->assertSame(1, $serviceA->notifications()->count());
        $this->assertSame(1, $serviceB->notifications()->count());
        $this->actingAs($serviceA, 'staff')->get(route('staff.dich_vu'))->assertOk()->assertSee('Có 1 thông báo đơn combo mới');
        $this->getJson(route('staff.thongbao.index'))->assertOk()->assertJsonPath('unread_count', 1);
        $this->patchJson(route('staff.thongbao.doc', $notification->id))->assertOk()->assertJsonPath('unread_count', 0);
    }

    public function test_no_combo_and_cancelled_stale_payment_do_not_notify_or_credit(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve'); $cashier = $this->employee('thu_ngan');
        $service = $this->employee('nhan_vien_dich_vu');
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), ['ghe_ids' => [$this->seat('A1')->id]])->assertCreated();
        $first = Ve::firstOrFail();
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.xacnhan', $first))->assertRedirect();
        $this->assertSame(0, $service->notifications()->count());
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), ['ghe_ids' => [$this->seat('A2')->id]])->assertCreated();
        $stale = Ve::latest('id')->firstOrFail();
        $this->actingAs($cashier, 'staff')->post(route('staff.thungan.huy', $stale))->assertRedirect();
        app(\App\Http\Controllers\Staff\ThuNganController::class)->xacNhan($stale);
        $this->assertSame('da_huy', $stale->fresh()->trang_thai);
        $this->assertNull($stale->fresh()->thu_luc);
        $this->assertSame(0, $service->notifications()->count());
    }

    public function test_notification_failure_rolls_back_payment_loyalty_and_notifications(): void
    {
        $seller = $this->employee('nhan_vien_ban_ve'); $cashier = $this->employee('thu_ngan');
        $service = $this->employee('nhan_vien_dich_vu');
        $customer = \App\Models\User::factory()->create(['so_dien_thoai' => '0905566778', 'tong_tien_da_chi' => 0, 'diem_tich_luy' => 0]);
        $combo = ComboDichVu::create(['ten_combo' => 'Rollback combo', 'gia' => 65000, 'con_ban' => true]);
        $this->actingAs($seller, 'staff')->postJson(route('staff.banve.luu', $this->show), [
            'ghe_ids' => [$this->seat('A1')->id], 'so_dien_thoai_khach' => $customer->so_dien_thoai,
            'combo_so_luong' => [$combo->id => 1],
        ])->assertCreated();
        $ticket = Ve::firstOrFail();
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSent::class, function () { throw new \RuntimeException('Simulated notification failure'); });
        $this->actingAs($cashier, 'staff');
        try {
            app(\App\Http\Controllers\Staff\ThuNganController::class)->xacNhan($ticket);
            $this->fail('Expected notification failure');
        } catch (\RuntimeException $error) { $this->assertSame('Simulated notification failure', $error->getMessage()); }
        $this->assertSame('cho_thanh_toan', $ticket->fresh()->trang_thai);
        $this->assertSame(0, (int) $customer->fresh()->tong_tien_da_chi);
        $this->assertSame(0, (int) $customer->fresh()->diem_tich_luy);
        $this->assertSame(0, $service->notifications()->count());
    }

    private function employee(string $role): NhanVien
    {
        $staff = NhanVien::create(['chi_nhanh_id' => $this->branch->id, 'ho_ten' => $role, 'email' => uniqid().'@example.test',
            'password' => bcrypt('secret123'), 'vai_tro' => $role, 'trang_thai' => 'dang_lam']);
        PhanCa::create(['chi_nhanh_id' => $this->branch->id, 'nhan_vien_id' => $staff->id, 'ngay_lam' => today()->toDateString(),
            'gio_bat_dau' => '09:00', 'gio_ket_thuc' => '23:00', 'trang_thai' => 'di_lam', 'bat_dau_thuc_te' => now()]);

        return $staff;
    }

    private function seat(string $code): Ghe
    {
        return Ghe::create(['phong_chieu_id' => $this->show->phong_chieu_id, 'ky_hieu_ghe' => $code, 'loai_ghe' => 'thuong', 'gia_them' => 0]);
    }
}
