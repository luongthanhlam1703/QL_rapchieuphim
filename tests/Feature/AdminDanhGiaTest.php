<?php

namespace Tests\Feature;

use App\Models\DanhGia;
use App\Models\NhanVien;
use App\Models\Phim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDanhGiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_staff_can_open_review_moderation_page(): void
    {
        $admin = $this->staff('admin');
        $manager = $this->staff('quan_ly');

        $this->actingAs($manager, 'staff')
            ->get(route('admin.danhgia.index'))
            ->assertForbidden();

        $this->actingAs($admin, 'staff')
            ->get(route('admin.danhgia.index'))
            ->assertOk();
    }

    public function test_admin_can_filter_reviews_by_movie_customer_rating_and_visibility(): void
    {
        $admin = $this->staff('admin');
        $matchingReview = $this->review(
            movieName: 'Interstellar',
            customerName: 'Nguyen Minh',
            stars: 5,
            visible: true,
            comment: 'Do not search this field'
        );
        $this->review(
            movieName: 'Hidden Film',
            customerName: 'Tran Hoa',
            stars: 5,
            visible: false,
            comment: 'Interstellar'
        );

        $response = $this->actingAs($admin, 'staff')->get(route('admin.danhgia.index', [
            'q' => 'Interstellar',
            'so_sao' => 5,
            'trang_thai' => 'dang_hien',
        ]));

        $response
            ->assertOk()
            ->assertSee($matchingReview->phim->ten_phim)
            ->assertDontSee('Hidden Film');
    }

    public function test_admin_toggle_only_changes_visibility(): void
    {
        $review = $this->review(stars: 4, visible: true, comment: 'Original customer words');

        $this->actingAs($this->staff('admin'), 'staff')
            ->patch(route('admin.danhgia.toggle', $review))
            ->assertRedirect();

        $review->refresh();

        $this->assertFalse($review->an_hien);
        $this->assertSame(4, $review->so_sao);
        $this->assertSame('Original customer words', $review->binh_luan);
    }

    public function test_admin_can_permanently_delete_review(): void
    {
        $review = $this->review();

        $this->actingAs($this->staff('admin'), 'staff')
            ->delete(route('admin.danhgia.destroy', $review))
            ->assertRedirect();

        $this->assertDatabaseMissing('danh_gia', [
            'id' => $review->id,
        ]);
    }

    private function staff(string $role): NhanVien
    {
        return NhanVien::create([
            'ho_ten' => ucfirst($role),
            'email' => $role . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'vai_tro' => $role,
            'trang_thai' => 'dang_lam',
        ]);
    }

    private function review(
        string $movieName = 'Demo Movie',
        string $customerName = 'Demo Customer',
        int $stars = 3,
        bool $visible = true,
        string $comment = 'Useful review'
    ): DanhGia {
        $movie = Phim::create([
            'ten_phim' => $movieName,
            'the_loai' => 'Drama',
            'thoi_luong' => 120,
            'trang_thai' => 'dang_chieu',
        ]);

        $user = User::create([
            'username' => 'customer' . uniqid(),
            'name' => $customerName,
            'email' => 'customer' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
        ]);

        return DanhGia::create([
            'user_id' => $user->id,
            'phim_id' => $movie->id,
            'so_sao' => $stars,
            'binh_luan' => $comment,
            'an_hien' => $visible,
        ]);
    }
}
