<?php

namespace App\Http\Controllers;

use App\Models\ChiNhanh;
use App\Models\DatBaoPhong;
use App\Services\DatBaoPhongService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DatBaoPhongController extends Controller
{
    public function create()
    {
        $chiNhanhs = ChiNhanh::where('trang_thai', 'hoat_dong')->orderBy('ten_chi_nhanh')->get();

        return view('bao_phong.form', compact('chiNhanhs'));
    }

    public function store(Request $request, DatBaoPhongService $service)
    {
        $data = $request->validate([
            'chi_nhanh_id' => ['required', 'integer', Rule::exists('chi_nhanh', 'id')->where('trang_thai', 'hoat_dong')],
            'loai_khach' => 'required|in:ca_nhan,to_chuc',
            'ten_to_chuc' => 'exclude_unless:loai_khach,to_chuc|required|string|max:180',
            'nguoi_lien_he' => 'required|string|max:180',
            'email' => 'required|email:rfc|max:254',
            'dien_thoai' => ['required', 'regex:/^\+?[0-9][0-9 .-]{6,22}$/'],
            'so_khach' => 'required|integer|min:1|max:1000',
            'mong_muon_bat_dau' => 'required|date_format:Y-m-d\TH:i|after:now',
            'mong_muon_ket_thuc' => 'required|date_format:Y-m-d\TH:i|after:mong_muon_bat_dau',
            'cach_tra' => 'required|in:coc,toan_bo',
            'yeu_cau' => 'nullable|string|max:2000',
        ]);
        $service->kiemTra(Carbon::parse($data['mong_muon_bat_dau'])->isSameDay(Carbon::parse($data['mong_muon_ket_thuc'])),
            'Giờ bắt đầu và kết thúc cần cùng ngày.');
        $don = DB::transaction(function () use ($data, $request, $service) {
            $don = DatBaoPhong::create($data + [
                'user_id' => $request->user('web')?->id, 'ma_don' => 'BP-'.Str::upper(Str::random(14)),
            ]);
            $service->emailKhachVangLai($don, 'Đã nhận yêu cầu đặt bao phòng', 'Rạp sẽ kiểm tra lịch phòng và gửi báo giá.');

            return $don;
        });

        return redirect($don->urlKhach())->with('thongbao', 'Đã gửi yêu cầu đặt phòng.');
    }

    public function index(Request $request)
    {
        $dons = DatBaoPhong::with('chiNhanh')->where('user_id', $request->user('web')->id)->latest()->paginate(15);

        return view('bao_phong.cua_toi', compact('dons'));
    }

    public function show(Request $request, DatBaoPhong $datBaoPhong)
    {
        $this->kiemTraKhach($request, $datBaoPhong);
        $don = $datBaoPhong->load('chiNhanh', 'phongChieu', 'thanhToans');

        return response()->view('bao_phong.chi_tiet', compact('don'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function chapNhan(Request $request, DatBaoPhong $datBaoPhong, DatBaoPhongService $service)
    {
        $this->kiemTraKhach($request, $datBaoPhong);
        DB::transaction(function () use ($datBaoPhong, $service) {
            $don = DatBaoPhong::whereKey($datBaoPhong->id)->lockForUpdate()->firstOrFail();
            $service->kiemTra($don->trang_thai === 'cho_thanh_toan' && $don->han_thanh_toan->isFuture(),
                'Báo giá đã hết hạn hoặc đơn đã chuyển trạng thái.');
            if (! $don->chap_nhan_luc) {
                $don->update(['chap_nhan_luc' => now()]);
            }
        });

        return redirect($datBaoPhong->urlKhach())->with('thongbao', 'Đã đồng ý báo giá.');
    }

    public function kiemTraKhach(Request $request, DatBaoPhong $don): void
    {
        abort_unless($don->user_id !== null
            ? (int) $request->user('web')?->id === (int) $don->user_id
            : $request->hasValidSignature(), 403);
    }
}
