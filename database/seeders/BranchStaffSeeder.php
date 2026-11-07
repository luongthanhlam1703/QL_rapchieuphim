<?php

namespace Database\Seeders;

use App\Models\ChiNhanh;
use App\Models\NhanVien;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BranchStaffSeeder extends Seeder
{
    public const ROLES = [
        'quan_ly' => 'Quản lý',
        'thu_ngan' => 'Thu ngân',
        'nhan_vien_ban_ve' => 'Nhân viên bán vé',
        'nhan_vien_dich_vu' => 'Nhân viên dịch vụ',
        'nhan_vien_soat_ve' => 'Nhân viên soát vé',
        'ky_thuat_vien' => 'Kỹ thuật viên',
    ];

    public function run(): void
    {
        $created = DB::transaction(function () {
            $created = [];
            $password = null;
            $names = ['Nguyễn Minh Quân', 'Trần Thu Hà', 'Lê Hoàng Nam', 'Phạm Ngọc Anh', 'Hoàng Đức Huy', 'Đỗ Thanh Tùng',
                'Võ Minh Khang', 'Đặng Thùy Linh', 'Bùi Quốc Bảo', 'Ngô Khánh Vy', 'Hồ Tuấn Kiệt', 'Dương Gia Hưng',
                'Trương Anh Dũng', 'Đinh Phương Thảo', 'Mai Nhật Minh', 'Lý Ngọc Hân', 'Cao Thành Đạt', 'Phan Hải Đăng'];

            // Lock branches so concurrent runs cannot create duplicate role slots.
            foreach (ChiNhanh::orderBy('id')->lockForUpdate()->get() as $branch) {
                foreach (self::ROLES as $role => $label) {
                    if (NhanVien::where('chi_nhanh_id', $branch->id)->where('vai_tro', $role)
                        ->where('trang_thai', 'dang_lam')->exists()) {
                        continue;
                    }

                    $emailBase = $role . '.cn' . $branch->id;
                    $email = $emailBase . '@rap.test';
                    // Never overwrite an existing account or reactivate a former employee.
                    for ($suffix = 2; NhanVien::where('email', $email)->exists(); $suffix++) {
                        $email = $emailBase . '.' . $suffix . '@rap.test';
                    }
                    $password ??= Hash::make('123456');
                    $staff = NhanVien::create([
                        'chi_nhanh_id' => $branch->id,
                        'ho_ten' => $names[count($created) % count($names)],
                        'email' => $email,
                        'password' => $password,
                        'so_dien_thoai' => null,
                        'vai_tro' => $role,
                        'trang_thai' => 'dang_lam',
                    ]);
                    $created[] = [$branch->ten_chi_nhanh, $label, $staff->ho_ten, $email];
                }
            }

            return $created;
        });

        $this->command?->table(['Chi nhánh', 'Chức vụ', 'Họ tên mẫu', 'Email'], $created);
        $this->command?->info('Đã thêm ' . count($created) . ' tài khoản mẫu; giữ nguyên tài khoản hiện có.');
    }
}
