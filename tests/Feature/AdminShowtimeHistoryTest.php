<?php

namespace Tests\Feature;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShowtimeHistoryTest extends TestCase
{
    use RefreshDatabase;

    private ChiNhanh $branch;
    private PhongChieu $room;
    private Phim $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 11, 23)->setTime(12, 0));
        $this->actingAs(NhanVien::create([
            'ho_ten' => 'Admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'vai_tro' => 'admin',
            'trang_thai' => 'dang_lam',
        ]), 'staff');
        $this->branch = ChiNhanh::create([
            'ten_chi_nhanh' => 'Rạp thử',
            'dia_chi' => 'Đà Nẵng',
            'trang_thai' => 'hoat_dong',
        ]);
        $this->room = $this->branch->phongChieus()->create([
            'ten_phong' => 'Phòng 1',
            'suc_chua' => 10,
            'trang_thai' => 'hoat_dong',
        ]);
        $this->movie = Phim::create([
            'ten_phim' => 'Phim thử',
            'the_loai' => 'Hành động',
            'thoi_luong' => 120,
            'trang_thai' => 'dang_chieu',
        ]);
    }

    public function test_started_showtimes_cannot_be_edited_or_deleted(): void
    {
        $finished = $this->showtime('08:00', '10:00');
        $started = $this->showtime('12:00', '14:00');
        $upcoming = $this->showtime('16:00', '18:00');
        $list = route('admin.suatchieu.chinhanh', ['chiNhanh' => $this->branch, 'ngay_chieu' => '2026-11-23']);

        $this->get($list)->assertOk()
            ->assertSee('value="' . $finished->id . '" data-bulk-showtime disabled', false)
            ->assertSee('value="' . $upcoming->id . '" data-bulk-showtime', false)
            ->assertDontSee('value="' . $upcoming->id . '" data-bulk-showtime disabled', false);

        foreach ([$finished, $started] as $show) {
            $this->get(route('admin.suatchieu.edit', $show))->assertRedirect()->assertSessionHasErrors('loi');
            $this->put(route('admin.suatchieu.update', $show), $show->getAttributes())
                ->assertRedirect()->assertSessionHasErrors('loi');
            $this->from($list)->delete(route('admin.suatchieu.destroy', $show))
                ->assertRedirect($list)->assertSessionHasErrors('loi');
        }

        $bulk = route('admin.suatchieu.bulk_destroy');
        $this->from($list)->delete($bulk, ['suat_chieu_ids' => [$finished->id, $upcoming->id]])
            ->assertRedirect($list)->assertSessionHasErrors('loi');
        $this->assertDatabaseCount('suat_chieu', 3);

        $this->get(route('admin.suatchieu.edit', $upcoming))->assertOk();
        $this->put(route('admin.suatchieu.update', $upcoming), [
            ...$upcoming->getAttributes(),
            'gia_ve_goc' => 90000,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('suat_chieu', ['id' => $upcoming->id, 'gia_ve_goc' => 90000]);
        $this->delete($bulk, ['suat_chieu_ids' => [$upcoming->id]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('suat_chieu', ['id' => $upcoming->id]);
    }

    public function test_deleting_a_movie_room_or_branch_cannot_remove_a_finished_showtime(): void
    {
        $finished = $this->showtime('08:00', '10:00');

        $this->delete(route('admin.phim.destroy', $this->movie))->assertSessionHasErrors('loi');
        $this->delete(route('admin.chinhanh.destroy', $this->branch))->assertSessionHasErrors('loi');
        $this->put(route('admin.chinhanh.update', $this->branch), [
            ...$this->branch->getAttributes(),
            'phongs_json' => json_encode([
                ['ten_phong' => 'Phòng mới', 'so_do_ghe' => [[['loai_ghe' => 'thuong']]]],
            ]),
        ])->assertRedirect(route('admin.chinhanh.edit', $this->branch))
            ->assertSessionHas('canhBaoPhong', fn ($warnings) => $warnings[0]['suats'][0]['da_chieu_xong'] === 1);

        $this->assertDatabaseHas('suat_chieu', ['id' => $finished->id]);
    }

    private function showtime(string $start, string $end): SuatChieu
    {
        return SuatChieu::create([
            'phim_id' => $this->movie->id,
            'phong_chieu_id' => $this->room->id,
            'ngay_chieu' => '2026-11-23',
            'gio_bat_dau' => $start,
            'gio_ket_thuc' => $end,
            'gia_ve_goc' => 80000,
            'gia_ve_doi' => 160000,
        ]);
    }
}
