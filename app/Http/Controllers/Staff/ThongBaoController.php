<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\NhanVien;
use App\Notifications\StaffNotification;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ThongBaoController extends Controller
{
    public function daGui()
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        $thongBaos = DatabaseNotification::with('notifiable')
            ->where('data->loai', 'noi_bo')->where('data->chi_nhanh_id', (int) $chiNhanhId)
            ->whereHasMorph('notifiable', [NhanVien::class], fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId))
            ->latest()->paginate(20);

        return view('staff.thong_bao.da_gui', compact('thongBaos'));
    }

    public function index(Request $request)
    {
        $thongBaos = auth('staff')->user()->notifications()->paginate(20);

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('staff.thong_bao._seller_list', compact('thongBaos'))->render(),
                'unread_count' => auth('staff')->user()->unreadNotifications()->count(),
            ]);
        }

        return view('staff.thong_bao.index', compact('thongBaos'));
    }

    public function doc(Request $request, string $id)
    {
        auth('staff')->user()->notifications()->findOrFail($id)->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => auth('staff')->user()->unreadNotifications()->count()]);
        }

        return redirect()->route('staff.thongbao.index');
    }

    public function tao()
    {
        $nhanViens = $this->nguoiNhan()->orderBy('ho_ten')->get();

        return view('staff.thong_bao.tao', compact('nhanViens'));
    }

    public function gui(Request $request)
    {
        $data = $request->validate([
            'nhan_vien_id' => ['nullable', 'integer', 'min:1'],
            'tieu_de' => ['required', 'string', 'max:200'],
            'noi_dung' => ['required', 'string', 'max:5000'],
        ]);
        $nguoiNhan = $this->nguoiNhan();
        if (! empty($data['nhan_vien_id'])) {
            $nguoiNhan->whereKey($data['nhan_vien_id']);
        }
        $nhanViens = $nguoiNhan->get();
        abort_if($nhanViens->isEmpty(), 422, 'Không tìm thấy nhân viên đang làm việc trong chi nhánh.');

        $dotGui = (string) Str::uuid();
        DB::transaction(function () use ($nhanViens, $data, $dotGui) {
            foreach ($nhanViens as $nhanVien) {
                $nhanVien->notify(new StaffNotification([
                    'loai' => 'noi_bo', 'chi_nhanh_id' => (int) auth('staff')->user()->chi_nhanh_id,
                    'nguoi_gui_id' => auth('staff')->id(), 'dot_gui' => $dotGui,
                    'tieu_de' => $data['tieu_de'],
                    'noi_dung' => $data['noi_dung'],
                    'nguoi_gui' => auth('staff')->user()->ho_ten,
                ]));
            }
        });

        return redirect()->route('staff.quanly.thongbao.tao')->with('thongbao', 'Đã gửi thông báo đến '.$nhanViens->count().' nhân viên.');
    }

    private function nguoiNhan()
    {
        $chiNhanhId = auth('staff')->user()->chi_nhanh_id;
        abort_if(! $chiNhanhId, 403, 'Tài khoản chưa được phân công chi nhánh.');

        return NhanVien::where('chi_nhanh_id', $chiNhanhId)
            ->where('trang_thai', 'dang_lam')
            ->whereIn('vai_tro', ['thu_ngan', 'nhan_vien_ban_ve', 'nhan_vien_dich_vu', 'nhan_vien_soat_ve', 'ky_thuat_vien']);
    }
}
