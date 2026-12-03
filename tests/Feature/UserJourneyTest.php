<?php

namespace Tests\Feature;

use App\Mail\VeThanhToanThanhCongMail;
use App\Models\{ChiNhanh, ComboDichVu, Ghe, HoanTienTaiQuay, Phim, PhongChieu, SuatChieu, ThanhToanOnline, User, Ve};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.vnpay.enabled' => false]);
        Mail::fake();
        Notification::fake();
    }

    public function test_member_can_book_seats_and_combo_pay_and_find_receipt_in_history(): void
    {
        [$show, $seats, $combo] = $this->show();
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/phim/' . $show->phim_id)->assertOk()->assertSee('Suất chiếu');
        $this->get('/dat-ve/' . $show->id)->assertOk()->assertViewIs('dat_ve.chon_ghe')->assertSee('id="party-size"', false)->assertViewHas('soNguoi', null);
        $this->get('/dat-ve/' . $show->id . '?so_nguoi=2')->assertOk()->assertViewIs('dat_ve.chon_ghe')->assertSee('booking-estimate');
        $response = $this->post('/dat-ve/' . $show->id . '/xac-nhan', [
            'so_nguoi' => 2, 'ghe_ids' => $seats->pluck('id')->all(), 'combo_so_luong' => [$combo->id => 1],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $tickets = Ve::where('user_id', $user->id)->get();
        $ids = $tickets->pluck('id')->implode(',');
        $this->assertCount(2, $tickets);
        $this->assertSame(240000, (int) $tickets->sum('tong_tien'));
        $this->assertCount(1, $tickets->pluck('ma_dat_ve')->unique());
        $this->get($response->headers->get('Location'))->assertOk()->assertSee('data-hold-until', false)->assertSee('240.000');
        $this->get('/ve-cua-toi')->assertOk()->assertSee('ids=' . rawurlencode($ids), false);
        $this->get('/ve-cua-toi/' . $tickets->first()->id)->assertOk()->assertSee('ids=' . rawurlencode($ids), false);

        $this->post(route('datve.thanhtoan.xacnhan'), ['ids' => $ids, 'payment_method' => 'vnpay'])->assertSessionHasNoErrors()->assertRedirect();
        $order = ThanhToanOnline::sole();
        $this->get(route('datve.payment.test', $order))->assertOk()->assertSee('Môi trường test');
        $result = $this->post(route('datve.payment.test.hoantat', $order), ['payment_test_method' => 'vnpay_qr', 'test_otp' => '123456'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('da_thanh_toan', $order->fresh()->trang_thai);
        $this->assertSame(2, Ve::where('trang_thai', 'da_thanh_toan')->count());
        $this->get($result->headers->get('Location'))->assertOk()->assertSee('Đặt vé thành công!')->assertSee('<svg', false);
        $this->get('/ve-cua-toi/' . $tickets->first()->id)->assertOk()->assertSee('Đưa mã này');
        $this->get('/lich-su-giao-dich')->assertOk()->assertSee($order->ma_don)->assertViewHas('giaoDichList', fn ($items) => $items->total() === 1);
        Mail::assertSent(VeThanhToanThanhCongMail::class);

        // Reopening a paid checkout shows its receipt without charging twice.
        $this->get(route('datve.thanhtoan', ['ids' => $ids]))->assertRedirect(route('datve.thanhcong', ['ids' => $ids]));
        $spent = $user->fresh()->tong_tien_da_chi;
        $this->post(route('datve.payment.test.hoantat', $order), ['payment_test_method' => 'vnpay_qr', 'test_otp' => '123456'])->assertRedirect();
        $this->assertSame($spent, $user->fresh()->tong_tien_da_chi);
    }

    public function test_guest_can_book_and_receive_qr_without_an_account(): void
    {
        [$show, $seats] = $this->show();
        $this->post('/dat-ve/' . $show->id . '/xac-nhan', ['so_nguoi' => 1, 'ghe_ids' => [$seats->first()->id]])->assertRedirect();
        $ticket = Ve::sole();
        $this->assertNull($ticket->user_id);
        $this->withCookie(config('session.cookie'), $ticket->guest_session_id);
        $this->get(route('datve.thanhtoan', ['ids' => $ticket->id]))->assertOk()->assertSee('Thông tin nhận vé');
        $this->post(route('datve.thanhtoan.xacnhan'), [
            'ids' => (string) $ticket->id, 'payment_method' => 'vnpay',
            'khach_ten' => 'Guest Test', 'khach_email' => 'guest@example.test', 'khach_so_dien_thoai' => '0900000000',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $order = ThanhToanOnline::sole();
        $result = $this->post(route('datve.payment.test.hoantat', $order), ['payment_test_method' => 'vnpay_qr', 'test_otp' => '123456'])->assertRedirect();
        $this->get($result->headers->get('Location'))->assertOk()->assertSee('Đặt vé thành công!')->assertSee('Guest Test');
        $this->assertSame('da_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_customer_cannot_read_pay_or_cancel_another_customers_ticket(): void
    {
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner);
        $this->actingAs(User::factory()->create());
        $this->get('/ve-cua-toi/' . $ticket->id)->assertForbidden();
        $this->delete('/ve-cua-toi/' . $ticket->id . '/huy')->assertForbidden();
        $this->get(route('datve.thanhtoan', ['ids' => $ticket->id]))->assertRedirect(route('datve.danhsachve'));
        $this->get(route('datve.thanhcong', ['ids' => $ticket->id]))->assertOk()->assertDontSee('Đặt vé thành công!');
        $this->get('/lich-su-giao-dich')->assertOk()->assertDontSee($ticket->ma_ve);
    }

    public function test_guest_session_cannot_read_another_guests_order(): void
    {
        $ticket = $this->ticket(null, ['guest_session_id' => 'another-session']);
        $this->withSession(['guest_ve_ids' => [$ticket->id]])
            ->get(route('datve.thanhtoan', ['ids' => $ticket->id]))->assertRedirect('/');
    }

    public function test_expired_hold_is_cancelled_and_cannot_open_checkout(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user, ['giu_den' => now()->subMinute()]);
        $this->actingAs($user)->get(route('datve.thanhtoan', ['ids' => $ticket->id]))->assertRedirect(route('lichchieu.danh_sach'));
        $this->assertSame('da_huy', $ticket->fresh()->trang_thai);
        $this->get('/ve-cua-toi')->assertOk()->assertDontSee('Thanh toán đơn');
    }

    public function test_unpaid_order_never_shows_success_or_ticket_qr(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user);
        $this->actingAs($user)->get(route('datve.thanhcong', ['ids' => $ticket->id]))->assertOk()
            ->assertSee('Chưa tìm thấy vé đã thanh toán')->assertDontSee('Đặt vé thành công!');
        $this->get('/ve-cua-toi/' . $ticket->id)->assertOk()->assertSee('Chưa phát mã QR vé')->assertDontSee('Đưa mã này');
    }

    public function test_duplicate_seats_and_seats_from_other_rooms_are_rejected(): void
    {
        [$show, $seats] = $this->show();
        [, $otherSeats] = $this->show();
        $this->post('/dat-ve/' . $show->id . '/xac-nhan', ['so_nguoi' => 2, 'ghe_ids' => [$seats->first()->id, $seats->first()->id]])->assertSessionHasErrors('ghe_ids.0');
        $this->post('/dat-ve/' . $show->id . '/xac-nhan', ['so_nguoi' => 1, 'ghe_ids' => [$otherSeats->first()->id]])->assertSessionHasErrors('ghe_ids.0');
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_a_seat_held_by_another_customer_cannot_be_booked(): void
    {
        $ticket = $this->ticket(User::factory()->create());
        $this->actingAs(User::factory()->create())->post('/dat-ve/' . $ticket->suat_chieu_id . '/xac-nhan', ['so_nguoi' => 1, 'ghe_ids' => [$ticket->ghe_id]])
            ->assertSessionHasErrors('loi');
        $this->assertDatabaseCount('ve', 1);
    }

    public function test_closed_show_has_a_themed_recovery_page(): void
    {
        [$show] = $this->show();
        $show->update(['ngay_chieu' => now()->subDay()->toDateString()]);
        $this->get('/dat-ve/' . $show->id)->assertStatus(423)->assertSee('Quay lại chọn suất chiếu')->assertSee('user-flows.css');
    }

    public function test_test_payment_endpoints_are_disabled_when_vnpay_is_enabled(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user);
        $this->actingAs($user)->post(route('datve.thanhtoan.xacnhan'), ['ids' => (string) $ticket->id, 'payment_method' => 'vnpay'])->assertRedirect();
        $order = ThanhToanOnline::sole();
        config(['services.vnpay.enabled' => true]);
        $this->get(route('datve.payment.test', $order))->assertNotFound();
        $this->post(route('datve.payment.test.hoantat', $order), ['payment_test_method' => 'vnpay_qr', 'test_otp' => '123456'])->assertNotFound();
        $this->assertSame('cho_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_saved_films_can_be_added_and_removed(): void
    {
        [$show] = $this->show();
        $this->actingAs(User::factory()->create());
        $this->post('/phim/' . $show->phim_id . '/xem-sau')->assertRedirect();
        $this->get('/phim-xem-sau')->assertOk()->assertSee($show->phim->ten_phim);
        $this->post('/phim/' . $show->phim_id . '/xem-sau')->assertRedirect();
        $this->get('/phim-xem-sau')->assertOk()->assertSee('Bạn chưa lưu phim nào.');
    }

    public function test_paid_ticket_can_be_cancelled_without_deleting_history(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user, ['trang_thai' => 'da_thanh_toan']);
        $this->actingAs($user)->delete(route('datve.huyve', $ticket), ['ly_do' => ['doi_lich']])
            ->assertRedirect(route('datve.chitietve', $ticket));
        $this->assertDatabaseHas('ve', ['id' => $ticket->id, 'trang_thai' => 'da_thanh_toan']);
        $this->post(route('datve.xacnhanhuy', $ticket))->assertRedirect(route('datve.chitietve', $ticket));
        $this->assertDatabaseHas('ve', ['id' => $ticket->id, 'trang_thai' => 'da_huy']);
        $this->get('/ve-cua-toi/' . $ticket->id)->assertOk()->assertSee('Vé đã hủy và không có giá trị vào rạp.');
        $this->get('/lich-su-giao-dich')->assertOk()->assertSee('Đã hủy');
    }

    public function test_used_ticket_and_ticket_within_two_hours_cannot_be_cancelled(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user, ['trang_thai' => 'da_thanh_toan', 'da_soat_ve' => true]);
        $this->actingAs($user)->delete('/ve-cua-toi/' . $ticket->id . '/huy')->assertSessionHasErrors('loi');
        $this->get('/ve-cua-toi/' . $ticket->id)->assertOk()->assertSee('Vé đã được sử dụng, không thể hủy.')->assertDontSee('>Yêu cầu trả vé</button>', false);
        $ticket->update(['da_soat_ve' => false]);
        $ticket->suatChieu->update(['ngay_chieu' => now()->toDateString(), 'gio_bat_dau' => now()->addHour()->format('H:i:s')]);
        $this->delete('/ve-cua-toi/' . $ticket->id . '/huy')->assertSessionHasErrors('loi');
        $this->assertSame('da_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_late_simulated_payment_preserves_expired_state_instead_of_throwing_500(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user);
        $this->actingAs($user)->post(route('datve.thanhtoan.xacnhan'), ['ids' => (string) $ticket->id, 'payment_method' => 'vnpay'])->assertRedirect();
        $order = ThanhToanOnline::sole();
        $ticket->update(['giu_den' => now()->subMinute()]);
        $this->post(route('datve.payment.test.hoantat', $order), ['payment_test_method' => 'vnpay_qr', 'test_otp' => '123456'])
            ->assertRedirect()->assertSessionHasErrors('loi');
        $this->assertSame('qua_han', $order->fresh()->trang_thai);
        $this->assertSame('da_huy', $ticket->fresh()->trang_thai);
        Mail::assertNothingSent();
    }

    public function test_unsigned_payment_return_does_not_modify_order_and_cannot_issue_tickets(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user);
        $this->actingAs($user)->post(route('datve.thanhtoan.xacnhan'), ['ids' => (string) $ticket->id, 'payment_method' => 'vnpay'])->assertRedirect();
        $order = ThanhToanOnline::sole();
        $order->update(['du_lieu_gui' => ['vnp_TxnRef' => 'test-ref']]);
        $this->get(route('datve.payment.return', ['gateway' => 'vnpay', 'vnp_TxnRef' => 'test-ref', 'vnp_ResponseCode' => '00']))
            ->assertRedirect()->assertSessionHasErrors('loi');
        $this->assertSame('cho_thanh_toan', $order->fresh()->trang_thai);
        $this->assertSame('cho_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_valid_signature_with_wrong_amount_cannot_issue_tickets(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user);
        $this->actingAs($user)->post(route('datve.thanhtoan.xacnhan'), ['ids' => (string) $ticket->id, 'payment_method' => 'vnpay'])->assertRedirect();
        $order = ThanhToanOnline::sole();
        $order->update(['du_lieu_gui' => ['vnp_TxnRef' => 'test-ref']]);
        $this->mock(\App\Services\PaymentGatewayService::class)->shouldReceive('xacThucVnpay')->once()->andReturn(true);
        $this->get(route('datve.payment.return', ['gateway' => 'vnpay', 'vnp_TxnRef' => 'test-ref', 'vnp_ResponseCode' => '00', 'vnp_Amount' => 1]))
            ->assertRedirect()->assertSessionHasErrors('loi');
        $this->assertSame('cho_thanh_toan', $ticket->fresh()->trang_thai);
    }

    public function test_customer_can_review_only_after_overnight_show_ends(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-10-23 22:00:00', 'Asia/Ho_Chi_Minh'));
        $user = User::factory()->create();
        $ticket = $this->ticket($user, ['trang_thai' => 'da_thanh_toan']);
        $ticket->suatChieu->update(['ngay_chieu' => '2026-10-23', 'gio_bat_dau' => '23:30:00', 'gio_ket_thuc' => '01:30:00']);
        $this->actingAs($user)->post('/phim/' . $ticket->suatChieu->phim_id . '/danh-gia', ['so_sao' => 5])->assertSessionHasErrors();
        $this->assertDatabaseCount('danh_gia', 0);
        $this->travelTo(\Carbon\Carbon::parse('2026-10-24 02:00:00', 'Asia/Ho_Chi_Minh'));
        $this->flushSession();
        $this->post('/phim/' . $ticket->suatChieu->phim_id . '/danh-gia', ['so_sao' => 5, 'binh_luan' => 'Phim hay'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $review = \App\Models\DanhGia::sole();
        $this->actingAs(User::factory()->create())->delete('/danh-gia/' . $review->id)->assertForbidden();
        $this->actingAs($user)->delete('/danh-gia/' . $review->id)->assertRedirect();
        $this->assertDatabaseCount('danh_gia', 0);
        $this->travelBack();
    }

    public function test_all_public_pages_use_shared_theme_without_removed_tabs(): void
    {
        foreach (['/', '/phim', '/rap', '/lich-chieu', '/ho-tro', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk()->assertSee('css/user-flows.css', false)
                ->assertDontSee('href="' . url('/tin-tuc') . '"', false)->assertDontSee('href="' . url('/cong-dong') . '"', false);
        }
        $this->get('/login')->assertSee('Chào mừng trở lại');
        $this->get('/register')->assertSee('Đăng ký tài khoản');
        $this->get('/tin-tuc')->assertNotFound();
        $this->get('/cong-dong')->assertNotFound();
    }

    public function test_password_validation_errors_keep_the_password_panel_open(): void
    {
        $this->actingAs(User::factory()->create());
        $this->from(route('profile.edit'))->put(route('password.update'), [
            'current_password' => 'incorrect', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->get(route('profile.edit'))->assertOk()->assertSee('password-card is-visible', false);
    }

    public function test_wallet_filters_keep_ownership_and_qr_is_only_shown_for_paid_tickets(): void
    {
        $user = User::factory()->create();
        $paid = $this->ticket($user, ['trang_thai' => 'da_thanh_toan']);
        $this->ticket($user, ['trang_thai' => 'da_huy']);
        $this->ticket($user);
        $this->ticket(User::factory()->create(), ['trang_thai' => 'da_thanh_toan']);
        $this->actingAs($user)->get('/ve-cua-toi?trang_thai=da_thanh_toan')->assertOk()
            ->assertViewHas('tongSoVe', 3)
            ->assertViewHas('veList', fn ($items) => $items->total() === 1 && $items->first()->id === $paid->id)
            ->assertSee('class="wallet-qr"', false);
        $this->get('/ve-cua-toi?trang_thai=da_huy')->assertOk()->assertDontSee('class="wallet-qr"', false);
    }

    public function test_wallet_refund_tab_lists_only_owned_tickets_with_recorded_refunds(): void
    {
        $user = User::factory()->create();
        $this->ticket($user, ['trang_thai' => 'da_huy']);
        $url = route('datve.danhsachve', ['trang_thai' => 'hoan_tien']);
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSee('class="active" href="' . $url . '"', false)
            ->assertSee('Chưa có vé được hoàn tiền.');

        $refunded = $this->ticket($user, ['trang_thai' => 'da_huy']);
        $foreign = $this->ticket(User::factory()->create(), ['trang_thai' => 'da_huy']);
        foreach ([$refunded, $foreign] as $ticket) {
            $receipt = HoanTienTaiQuay::create([
                'ma_phieu' => 'HTQ-' . $ticket->id,
                'chi_nhanh_id' => $ticket->suatChieu->phongChieu->chi_nhanh_id,
                'ten_nhan_vien' => 'Thu ngân kiểm thử',
                'ma_don' => $ticket->ma_ve,
                'so_tien' => 75000,
                'ly_do' => 'Kiểm thử',
            ]);
            $receipt->chiTiets()->create(['ve_id' => $ticket->id, 'ma_ve' => $ticket->ma_ve, 'so_tien' => 75000]);
        }

        $this->get($url)->assertOk()
            ->assertViewHas('veList', fn ($items) => $items->total() === 1 && $items->first()->id === $refunded->id)
            ->assertSee('Đã hoàn 75.000 đ')
            ->assertDontSee('class="wallet-qr"', false);
    }

    public function test_history_filters_search_and_stats_use_only_owned_orders(): void
    {
        $user = User::factory()->create();
        $paid = $this->ticket($user, ['trang_thai' => 'da_thanh_toan']);
        $paid->suatChieu->phim->update(['ten_phim' => 'Mưa Đỏ Rực Rỡ']);
        $cancelled = $this->ticket($user, ['trang_thai' => 'da_huy']);
        $pending = $this->ticket($user);
        ThanhToanOnline::create(['user_id' => $user->id, 'ma_don' => 'ORDER-EXPIRED', 'cong_thanh_toan' => 'vnpay',
            've_ids' => [$pending->id], 'tong_tien' => 90000, 'trang_thai' => 'qua_han']);
        $this->ticket(User::factory()->create(), ['bill_ten_phim' => 'PRIVATE-MOVIE']);
        $this->actingAs($user)->get('/lich-su-giao-dich?keyword=mua+do&trang_thai=da_thanh_toan')->assertOk()
            ->assertViewHas('giaoDichList', fn ($items) => $items->total() === 1 && $items->first()->ma_don === $paid->ma_ve)
            ->assertViewHas('thongKeGiaoDich', ['tong' => 3, 'thanh_cong' => 1, 'khong_thanh_cong' => 2])
            ->assertSee(route('datve.chitietve', $paid), false)->assertDontSee('PRIVATE-MOVIE');
        $this->get('/lich-su-giao-dich?trang_thai=that_bai')->assertOk()
            ->assertViewHas('giaoDichList', fn ($items) => $items->total() === 1 && $items->first()->ma_don === 'ORDER-EXPIRED');
        $this->get('/lich-su-giao-dich?keyword=' . $cancelled->ma_ve)->assertOk()
            ->assertViewHas('giaoDichList', fn ($items) => $items->total() === 1 && $items->first()->trang_thai === 'da_huy');
        $this->get('/lich-su-giao-dich?keyword=missing-order')->assertOk()->assertSee('Không tìm thấy giao dịch phù hợp');
    }

    public function test_wallet_and_history_pagination_keep_active_filters_and_search(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 6; $i++) {
            $this->ticket($user, ['trang_thai' => 'da_thanh_toan', 'bill_ten_phim' => 'Ledger Movie']);
        }
        $this->actingAs($user)->get('/ve-cua-toi?trang_thai=da_thanh_toan')->assertOk()->assertSee('ledger-pagination', false)
            ->assertViewHas('veList', fn ($items) => str_contains($items->nextPageUrl(), 'trang_thai=da_thanh_toan'));
        $this->get('/ve-cua-toi?trang_thai=da_thanh_toan&page=2')->assertOk()
            ->assertViewHas('veList', fn ($items) => $items->count() === 1);
        $this->get('/lich-su-giao-dich?trang_thai=da_thanh_toan&keyword=ledger')->assertOk()->assertSee('ledger-pagination', false)
            ->assertViewHas('giaoDichList', fn ($items) => str_contains($items->nextPageUrl(), 'keyword=ledger') && str_contains($items->nextPageUrl(), 'trang_thai=da_thanh_toan'));
        $this->get('/lich-su-giao-dich?trang_thai=da_thanh_toan&keyword=ledger&page=2')->assertOk()
            ->assertViewHas('giaoDichList', fn ($items) => $items->count() === 1);
    }

    public function test_account_tabs_share_one_header_styles_and_a_script_free_content_panel(): void
    {
        $this->actingAs(User::factory()->create());
        $sharedStyles = null;
        foreach (['/profile', '/phim-xem-sau', '/ve-cua-toi', '/lich-su-giao-dich'] as $url) {
            $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])->get($url)->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, substr_count($html, 'class="account-hero"'));
            $this->assertSame(1, substr_count($html, 'id="account-panel"'));
            $response->assertSee('account-tabs.js', false)->assertSee('account-page account-ledger', false);
            preg_match_all('/href="([^"]*\/css\/account[^" ]*)"/', $html, $matches);
            $sharedStyles ??= $matches[1];
            $this->assertCount(3, $matches[1]);
            $this->assertSame($sharedStyles, $matches[1]);
            $document = new \DOMDocument();
            $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($document);
            $this->assertSame(0, $xpath->query('//*[@id="account-panel"]//script | //*[@id="account-panel"]//style')->length);
        }
    }

    public function test_movie_detail_dates_and_available_seats_use_live_booking_data(): void
    {
        $ticket = $this->ticket(User::factory()->create(), ['trang_thai' => 'da_thanh_toan']);
        $show = $ticket->suatChieu;
        $secondSeat = Ghe::where('phong_chieu_id', $show->phong_chieu_id)->where('id', '!=', $ticket->ghe_id)->firstOrFail();
        Ve::create(['suat_chieu_id' => $show->id, 'ghe_id' => $secondSeat->id, 'ma_ve' => 'EXPIRED-SEAT', 'tong_tien' => 90000,
            'trang_thai' => 'cho_thanh_toan', 'nguon_dat' => 'online', 'giu_den' => now()->subMinute()]);
        $later = $show->replicate();
        $later->ngay_chieu = now()->addDays(9)->toDateString();
        $later->save();
        $this->get('/phim/' . $show->phim_id . '?ngay=' . $show->ngay_chieu)->assertOk()->assertSee('1 ghế trống')
            ->assertViewHas('ngayDangChon', $show->ngay_chieu)
            ->assertViewHas('ngayChieus', fn ($dates) => $dates->contains($later->ngay_chieu))
            ->assertViewHas('suatChieusTheoNgay', fn ($days) => $days->get($show->ngay_chieu)->first()->so_ghe_da_giu === 1);
        $this->get('/phim/' . $show->phim_id . '?ngay=' . $later->ngay_chieu)->assertOk()->assertViewHas('ngayDangChon', $later->ngay_chieu);
    }

    public function test_movie_detail_scores_exclude_hidden_reviews_and_owner_can_open_edit_form(): void
    {
        $user = User::factory()->create();
        $ticket = $this->ticket($user, ['trang_thai' => 'da_thanh_toan']);
        $ticket->suatChieu->update(['ngay_chieu' => now()->subDay()->toDateString()]);
        foreach ([[$user, 5, true, 'Review công khai'], [User::factory()->create(), 3, true, 'Review thứ hai'], [User::factory()->create(), 1, false, 'MODERATED-PRIVATE-CONTENT']] as [$author, $stars, $visible, $comment]) {
            \App\Models\DanhGia::create(['user_id' => $author->id, 'phim_id' => $ticket->suatChieu->phim_id, 'so_sao' => $stars, 'an_hien' => $visible, 'binh_luan' => $comment]);
        }
        $this->actingAs($user)->get('/phim/' . $ticket->suatChieu->phim_id)->assertOk()
            ->assertViewHas('diemTrungBinh', 4.0)->assertViewHas('danhGias', fn ($items) => $items->count() === 2)
            ->assertViewHas('duocDanhGia', true)->assertSee('Sửa đánh giá')->assertSee('Review công khai')
            ->assertSee('id="review-form"', false)->assertDontSee('MODERATED-PRIVATE-CONTENT');
    }

    public function test_party_size_must_be_selected_and_match_selected_seat_capacity(): void
    {
        [$show, $seats] = $this->show();
        $url = '/dat-ve/' . $show->id;
        $this->from($url)->post($url . '/xac-nhan', ['ghe_ids' => [$seats->first()->id]])
            ->assertSessionHasErrors('so_nguoi');
        foreach ([0, -1, 'invalid', 1.5, 3] as $invalid) {
            $this->from($url)->get($url . '?so_nguoi=' . urlencode((string) $invalid))
                ->assertRedirect($url)->assertSessionHasErrors('so_nguoi');
        }
        foreach ([[2, [$seats->first()->id]], [1, $seats->pluck('id')->all()]] as [$count, $ids]) {
            $this->from($url . '?so_nguoi=' . $count)->post($url . '/xac-nhan', ['so_nguoi' => $count, 'ghe_ids' => $ids])
                ->assertSessionHasErrors('ghe_ids');
        }
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_double_seat_counts_as_two_people_and_can_be_mixed_with_a_single_seat(): void
    {
        [$show, $seats] = $this->show();
        $seats->first()->update(['loai_ghe' => 'doi', 'ky_hieu_ghe' => 'A1-A2']);
        $seats->last()->update(['ky_hieu_ghe' => 'A3']);
        $url = '/dat-ve/' . $show->id;
        $this->get($url)->assertViewHas('soChoTrong', 3);
        $this->from($url . '?so_nguoi=1')->post($url . '/xac-nhan', [
            'so_nguoi' => 1, 'ghe_ids' => [$seats->first()->id],
        ])->assertSessionHasErrors('ghe_ids');
        $this->assertDatabaseCount('ve', 0);
        $this->get($url . '?so_nguoi=3')->assertOk()->assertSee('data-capacity="2"', false);
        $this->post($url . '/xac-nhan', ['so_nguoi' => 3, 'ghe_ids' => $seats->pluck('id')->all()])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('ve', 2);
    }

    public function test_party_size_options_exclude_held_seats_and_sold_out_show_does_not_open_seat_map(): void
    {
        $ticket = $this->ticket(User::factory()->create());
        $url = '/dat-ve/' . $ticket->suat_chieu_id;
        $this->get($url)->assertOk()->assertViewHas('soChoTrong', 1);
        $this->from($url)->get($url . '?so_nguoi=2')->assertSessionHasErrors('so_nguoi');
        $otherSeat = Ghe::where('phong_chieu_id', $ticket->suatChieu->phong_chieu_id)->where('id', '!=', $ticket->ghe_id)->firstOrFail();
        $otherTicket = $ticket->replicate();
        $otherTicket->ghe_id = $otherSeat->id;
        $otherTicket->ma_ve = 'SOLD-OUT-SECOND';
        $otherTicket->save();
        $this->get($url . '?so_nguoi=1')->assertOk()->assertViewIs('dat_ve.chon_ghe')
            ->assertViewHas('soChoTrong', 0)->assertDontSee('seat-booking-form');
    }

    private function show(): array
    {
        $branch = ChiNhanh::create(['ten_chi_nhanh' => 'CineViet Test', 'dia_chi' => 'Đà Nẵng', 'trang_thai' => 'hoat_dong']);
        $room = PhongChieu::create(['chi_nhanh_id' => $branch->id, 'ten_phong' => 'P1', 'suc_chua' => 2, 'trang_thai' => 'hoat_dong']);
        $movie = Phim::create(['ten_phim' => 'Phim kiểm thử ' . $branch->id, 'the_loai' => 'Hành động', 'thoi_luong' => 120, 'trang_thai' => 'dang_chieu']);
        $show = SuatChieu::create(['phim_id' => $movie->id, 'phong_chieu_id' => $room->id, 'ngay_chieu' => now()->addDay()->toDateString(), 'gio_bat_dau' => '19:00:00', 'gio_ket_thuc' => '21:00:00', 'gia_ve_goc' => 90000]);
        $seats = collect([
            Ghe::create(['phong_chieu_id' => $room->id, 'ky_hieu_ghe' => 'A1', 'loai_ghe' => 'thuong', 'gia_them' => 0]),
            Ghe::create(['phong_chieu_id' => $room->id, 'ky_hieu_ghe' => 'A2', 'loai_ghe' => 'vip', 'gia_them' => 10000]),
        ]);
        $combo = ComboDichVu::create(['ten_combo' => 'Combo kiểm thử', 'gia' => 50000, 'con_ban' => true]);
        return [$show, $seats, $combo];
    }

    private function ticket(?User $user, array $data = []): Ve
    {
        [$show, $seats] = $this->show();
        return Ve::create(array_merge(['user_id' => $user?->id, 'suat_chieu_id' => $show->id, 'ghe_id' => $seats->first()->id,
            'ma_ve' => 'TEST-' . $show->id, 'tong_tien' => 90000, 'trang_thai' => 'cho_thanh_toan',
            'nguon_dat' => 'online', 'giu_den' => now()->addMinutes(5), 'da_soat_ve' => false], $data));
    }
}
