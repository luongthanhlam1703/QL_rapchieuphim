<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChiNhanh;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Services\SuatChieuKhaDungService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SuatChieuController extends Controller
{
    private const TRANG_THAI_PHIM_CHO_PHEP = ['dang_chieu', 'sap_chieu'];
    private const DINH_DANG = ['2D' => '2D', '3D' => '3D', 'IMAX' => 'IMAX', '4DX' => '4DX'];
    private const NGON_NGU_HIEN_THI = [
        'Phụ đề Việt' => 'Phụ đề Việt',
        'Lồng tiếng Việt' => 'Lồng tiếng Việt',
        'Thuyết minh' => 'Thuyết minh',
    ];
    private const TRUONG_KHOA_KHI_CO_VE = ['phim_id', 'phong_chieu_id', 'ngay_chieu', 'gio_bat_dau', 'gio_ket_thuc'];
    private const TRUONG_DUOC_SUA_KHI_CO_VE = ['gia_ve_goc', 'gia_ve_doi', 'dinh_dang', 'ngon_ngu_hien_thi', 'ghi_chu'];

    public function index(Request $request): View
    {
        $ngayChieu = $request->filled('ngay_chieu')
            ? Carbon::parse($request->ngay_chieu)->format('Y-m-d')
            : today()->format('Y-m-d');

        $query = ChiNhanh::with('khuVuc')
            ->withCount('phongChieus')
            ->orderBy('ten_chi_nhanh');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('ten_chi_nhanh', 'like', '%' . $keyword . '%')
                    ->orWhere('dia_chi', 'like', '%' . $keyword . '%');
            });
        }

        $chiNhanhs = $query->paginate(10)->withQueryString();
        $ngayDemSuat = Carbon::parse($ngayChieu)->format('Y-m-d');
        $gioHienTai = Carbon::now('Asia/Ho_Chi_Minh')->format('H:i:s');
        $soSuatSapChieuTheoChiNhanh = SuatChieu::query()
            ->selectRaw('phong_chieu.chi_nhanh_id, count(*) as tong')
            ->join('phong_chieu', 'phong_chieu.id', '=', 'suat_chieu.phong_chieu_id')
            ->whereDate('ngay_chieu', $ngayDemSuat)
            ->where(function ($q) use ($gioHienTai) {
                $q->whereDate('ngay_chieu', '>', today())
                    ->orWhere(function ($subQuery) use ($gioHienTai) {
                        $subQuery->whereDate('ngay_chieu', today())
                            ->where('gio_bat_dau', '>', $gioHienTai);
                    });
            })
            ->groupBy('phong_chieu.chi_nhanh_id')
            ->pluck('tong', 'chi_nhanh_id');
        $soSuatDangChieuTheoChiNhanh = SuatChieu::query()
            ->selectRaw('phong_chieu.chi_nhanh_id, count(*) as tong')
            ->join('phong_chieu', 'phong_chieu.id', '=', 'suat_chieu.phong_chieu_id')
            ->whereDate('ngay_chieu', $ngayDemSuat)
            ->whereDate('ngay_chieu', today())
            ->where('gio_bat_dau', '<=', $gioHienTai)
            ->where('gio_ket_thuc', '>=', $gioHienTai)
            ->groupBy('phong_chieu.chi_nhanh_id')
            ->pluck('tong', 'chi_nhanh_id');
        $soSuatDaChieuTheoChiNhanh = SuatChieu::query()
            ->selectRaw('phong_chieu.chi_nhanh_id, count(*) as tong')
            ->join('phong_chieu', 'phong_chieu.id', '=', 'suat_chieu.phong_chieu_id')
            ->whereDate('ngay_chieu', $ngayDemSuat)
            ->where(function ($q) use ($gioHienTai) {
                $q->whereDate('ngay_chieu', '<', today())
                    ->orWhere(function ($subQuery) use ($gioHienTai) {
                        $subQuery->whereDate('ngay_chieu', today())
                            ->where('gio_ket_thuc', '<', $gioHienTai);
                    });
            })
            ->groupBy('phong_chieu.chi_nhanh_id')
            ->pluck('tong', 'chi_nhanh_id');

        return view('admin.suat_chieu.index_chi_nhanh', [
            'chiNhanhs' => $chiNhanhs,
            'ngayChieu' => $ngayChieu,
            'soSuatSapChieuTheoChiNhanh' => $soSuatSapChieuTheoChiNhanh,
            'soSuatDangChieuTheoChiNhanh' => $soSuatDangChieuTheoChiNhanh,
            'soSuatDaChieuTheoChiNhanh' => $soSuatDaChieuTheoChiNhanh,
        ]);
    }

    public function chiNhanh(Request $request, ChiNhanh $chiNhanh): View
    {
        $tuNgay = $request->filled('tu_ngay')
            ? Carbon::parse($request->tu_ngay)
            : ($request->filled('ngay_chieu') ? Carbon::parse($request->ngay_chieu) : today());

        $denNgay = $request->filled('den_ngay')
            ? Carbon::parse($request->den_ngay)
            : ($request->filled('ngay_chieu') ? $tuNgay->copy() : $tuNgay->copy()->addDays(6));

        if ($denNgay->lt($tuNgay)) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

        if ($tuNgay->diffInDays($denNgay) > 30) {
            $denNgay = $tuNgay->copy()->addDays(30);
        }

        $tuNgay = $tuNgay->format('Y-m-d');
        $denNgay = $denNgay->format('Y-m-d');
        $trangThaiSuat = in_array($request->input('trang_thai_suat'), ['da_chieu', 'dang_chieu', 'sap_chieu'], true)
            ? $request->input('trang_thai_suat')
            : '';
        $gioHienTai = Carbon::now('Asia/Ho_Chi_Minh')->format('H:i:s');

        $chiNhanh->load([
            'khuVuc',
            'phongChieus' => fn ($query) => $query->orderBy('ten_phong'),
            'phongChieus.suatChieus' => fn ($query) => $query
                ->with('phim')
                ->withCount('ves')
                ->whereDate('ngay_chieu', '>=', $tuNgay)
                ->whereDate('ngay_chieu', '<=', $denNgay)
                ->when($trangThaiSuat === 'da_chieu', function ($query) use ($gioHienTai) {
                    $query->where(function ($q) use ($gioHienTai) {
                        $q->whereDate('ngay_chieu', '<', today())
                            ->orWhere(function ($subQuery) use ($gioHienTai) {
                                $subQuery->whereDate('ngay_chieu', today())
                                    ->where('gio_ket_thuc', '<', $gioHienTai);
                            });
                    });
                })
                ->when($trangThaiSuat === 'dang_chieu', function ($query) use ($gioHienTai) {
                    $query->whereDate('ngay_chieu', today())
                        ->where('gio_bat_dau', '<=', $gioHienTai)
                        ->where('gio_ket_thuc', '>=', $gioHienTai);
                })
                ->when($trangThaiSuat === 'sap_chieu', function ($query) use ($gioHienTai) {
                    $query->where(function ($q) use ($gioHienTai) {
                        $q->whereDate('ngay_chieu', '>', today())
                            ->orWhere(function ($subQuery) use ($gioHienTai) {
                                $subQuery->whereDate('ngay_chieu', today())
                                    ->where('gio_bat_dau', '>', $gioHienTai);
                            });
                    });
                })
                ->orderBy('ngay_chieu')
                ->orderBy('gio_bat_dau'),
        ]);

        return view('admin.suat_chieu.chi_nhanh', [
            'chiNhanh' => $chiNhanh,
            'ngayChieu' => $tuNgay,
            'tuNgay' => $tuNgay,
            'denNgay' => $denNgay,
            'trangThaiSuat' => $trangThaiSuat,
            'openPhongId' => $request->input('open_phong_id'),
        ]);
    }

    public function create(Request $request): View
    {
        $phongChieu = $request->filled('phong_chieu_id')
            ? PhongChieu::with('chiNhanh')->find($request->phong_chieu_id)
            : null;

        return view('admin.suat_chieu.form', $this->duLieuForm([
            'suatChieu' => new SuatChieu([
                'phong_chieu_id' => $phongChieu?->id,
                'ngay_chieu' => $request->filled('ngay_chieu')
                    ? Carbon::parse($request->ngay_chieu)->format('Y-m-d')
                    : today()->format('Y-m-d'),
                'dinh_dang' => '2D',
                'ngon_ngu_hien_thi' => 'Phụ đề Việt',
            ]),
            'action' => route('admin.suatchieu.store'),
            'method' => 'POST',
            'daCoVe' => false,
            'returnChiNhanhId' => $request->input('chi_nhanh_id', $phongChieu?->chi_nhanh_id),
            'openPhongId' => $request->input('open_phong_id', $phongChieu?->id),
            'filterTuNgay' => $request->input('tu_ngay'),
            'filterDenNgay' => $request->input('den_ngay'),
            'filterTrangThaiSuat' => $request->input('trang_thai_suat'),
        ]));
    }

    public function store(Request $request, SuatChieuKhaDungService $khaDungService): RedirectResponse
    {
        $data = $this->validateData($request);
        $this->kiemTraTrangThaiTaiThoiDiemLuu($data);
        $this->kiemTraTrungLich($data, $khaDungService);

        SuatChieu::create($data);

        return $this->redirectSauKhiLuu($request, 'Đã thêm suất chiếu.');
    }

    public function edit(Request $request, SuatChieu $suatChieu): View|RedirectResponse
    {
        $suatChieu->load('phim', 'phongChieu.chiNhanh');

        if ($this->suatChieuBiKhoaSua($suatChieu)) {
            return $this->redirectKhiSuatBiKhoa($request, $suatChieu);
        }

        return view('admin.suat_chieu.form', $this->duLieuForm([
            'suatChieu' => $suatChieu,
            'action' => route('admin.suatchieu.update', $suatChieu),
            'method' => 'PUT',
            'daCoVe' => $suatChieu->ves()->exists(),
            'returnChiNhanhId' => $request->input('chi_nhanh_id', $suatChieu->phongChieu?->chi_nhanh_id),
            'openPhongId' => $request->input('open_phong_id', $suatChieu->phong_chieu_id),
            'filterTuNgay' => $request->input('tu_ngay'),
            'filterDenNgay' => $request->input('den_ngay'),
            'filterTrangThaiSuat' => $request->input('trang_thai_suat'),
        ]));
    }

    public function update(Request $request, SuatChieu $suatChieu, SuatChieuKhaDungService $khaDungService): RedirectResponse
    {
        if ($this->suatChieuBiKhoaSua($suatChieu)) {
            return $this->redirectKhiSuatBiKhoa($request, $suatChieu);
        }

        $data = $this->validateData($request);

        if ($suatChieu->ves()->exists()) {
            $this->chanDoiTruongDaKhoa($suatChieu, $data);
            $suatChieu->update(array_intersect_key($data, array_flip(self::TRUONG_DUOC_SUA_KHI_CO_VE)));

            return $this->redirectSauKhiLuu($request, 'Đã cập nhật thông tin phụ của suất chiếu.');
        }

        $this->kiemTraTrangThaiTaiThoiDiemLuu($data);
        $this->kiemTraTrungLich($data, $khaDungService, $suatChieu->id);

        $suatChieu->update($data);

        return $this->redirectSauKhiLuu($request, 'Đã cập nhật suất chiếu.');
    }

    public function destroy(Request $request, SuatChieu $suatChieu): RedirectResponse
    {
        if ($suatChieu->ves()->exists()) {
            return back()->withErrors(['loi' => 'Không thể xóa suất chiếu đã có vé.']);
        }

        if ($this->trangThaiThoiGianSuatChieu($suatChieu) === 'dang_chieu') {
            return back()->withErrors(['loi' => 'Không thể xóa suất chiếu đang chiếu. Hãy xóa trước giờ chiếu hoặc sau khi chiếu xong.']);
        }

        $suatChieu->delete();

        return $this->redirectSauKhiLuu($request, 'Đã xóa suất chiếu.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'suat_chieu_ids' => ['required', 'array', 'min:1'],
            'suat_chieu_ids.*' => ['integer', 'exists:suat_chieu,id'],
        ], [
            'suat_chieu_ids.required' => 'Chọn ít nhất một suất chiếu cần xóa.',
        ]);

        $suatChieus = SuatChieu::withCount('ves')
            ->whereIn('id', $data['suat_chieu_ids'])
            ->get();

        $coSuatBiKhoa = $suatChieus->contains(function (SuatChieu $suatChieu) {
            return $suatChieu->ves_count > 0
                || $this->trangThaiThoiGianSuatChieu($suatChieu) === 'dang_chieu';
        });

        if ($coSuatBiKhoa) {
            return back()->withErrors(['loi' => 'Chỉ có thể xóa nhanh các suất chưa có vé và không đang chiếu.']);
        }

        SuatChieu::whereIn('id', $suatChieus->pluck('id'))->delete();

        return $this->redirectSauKhiLuu($request, 'Đã xóa ' . $suatChieus->count() . ' suất chiếu.');
    }

    private function duLieuForm(array $data): array
    {
        return array_merge($data, [
            'phims' => Phim::whereIn('trang_thai', self::TRANG_THAI_PHIM_CHO_PHEP)
                ->orderBy('ten_phim')
                ->get(['id', 'ten_phim', 'thoi_luong', 'trang_thai']),
            'chiNhanhs' => ChiNhanh::where('trang_thai', 'hoat_dong')
                ->orderBy('ten_chi_nhanh')
                ->get(['id', 'ten_chi_nhanh', 'trang_thai']),
            'phongChieus' => PhongChieu::with('chiNhanh')
                ->whereHas('chiNhanh', fn ($q) => $q->where('trang_thai', 'hoat_dong'))
                ->orderBy('ten_phong')
                ->get(['id', 'ten_phong', 'chi_nhanh_id', 'trang_thai']),
            'dinhDangs' => self::DINH_DANG,
            'ngonNguHienThis' => self::NGON_NGU_HIEN_THI,
        ]);
    }

    private function redirectSauKhiLuu(Request $request, string $thongBao): RedirectResponse
    {
        if ($request->filled('return_chi_nhanh_id')) {
            $query = [];
            $openPhongId = $request->input('open_phong_id', $request->input('phong_chieu_id'));

            if ($openPhongId) {
                $query['open_phong_id'] = $openPhongId;
            }

            if ($request->filled('ngay_chieu')) {
                $query['ngay_chieu'] = $request->ngay_chieu;
            }

            if ($request->filled('tu_ngay')) {
                $query['tu_ngay'] = $request->tu_ngay;
            }

            if ($request->filled('den_ngay')) {
                $query['den_ngay'] = $request->den_ngay;
            }

            if ($request->filled('trang_thai_suat')) {
                $query['trang_thai_suat'] = $request->trang_thai_suat;
            }

            return redirect()
                ->route('admin.suatchieu.chinhanh', ['chiNhanh' => $request->return_chi_nhanh_id, ...$query])
                ->with('thongbao', $thongBao);
        }

        return redirect()->route('admin.suatchieu.index')->with('thongbao', $thongBao);
    }

    private function redirectKhiSuatBiKhoa(Request $request, SuatChieu $suatChieu): RedirectResponse
    {
        $suatChieu->loadMissing('phongChieu');

        $query = [
            'open_phong_id' => $request->input('open_phong_id', $suatChieu->phong_chieu_id),
            'ngay_chieu' => Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d'),
        ];

        if ($request->filled('tu_ngay')) {
            $query['tu_ngay'] = $request->tu_ngay;
        }

        if ($request->filled('den_ngay')) {
            $query['den_ngay'] = $request->den_ngay;
        }

        if ($request->filled('trang_thai_suat')) {
            $query['trang_thai_suat'] = $request->trang_thai_suat;
        }

        $chiNhanhId = $request->input('return_chi_nhanh_id')
            ?: $request->input('chi_nhanh_id')
            ?: $suatChieu->phongChieu?->chi_nhanh_id;

        if ($chiNhanhId) {
            return redirect()
                ->route('admin.suatchieu.chinhanh', ['chiNhanh' => $chiNhanhId, ...$query])
                ->withErrors(['loi' => 'Không thể sửa suất chiếu đang chiếu hoặc đã có vé.']);
        }

        return redirect()
            ->route('admin.suatchieu.index')
            ->withErrors(['loi' => 'Không thể sửa suất chiếu đang chiếu hoặc đã có vé.']);
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'phim_id' => ['required', 'integer', 'exists:phim,id'],
            'phong_chieu_id' => ['required', 'integer', 'exists:phong_chieu,id'],
            'ngay_chieu' => ['required', 'date'],
            'gio_bat_dau' => ['required', 'date_format:H:i'],
            'gio_ket_thuc' => ['required', 'date_format:H:i'],
            'gia_ve_goc' => ['required', 'numeric', 'min:0'],
            'gia_ve_doi' => ['required', 'numeric', 'min:0'],
            'dinh_dang' => ['nullable', 'in:2D,3D,IMAX,4DX'],
            'ngon_ngu_hien_thi' => ['nullable', 'in:Phụ đề Việt,Lồng tiếng Việt,Thuyết minh'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ], [
            'phim_id.required' => 'Chọn phim cho suất chiếu.',
            'phong_chieu_id.required' => 'Chọn phòng chiếu.',
            'ngay_chieu.required' => 'Chọn ngày chiếu.',
            'gio_bat_dau.required' => 'Chọn giờ bắt đầu.',
            'gio_ket_thuc.required' => 'Chọn giờ kết thúc.',
            'gia_ve_goc.required' => 'Nhập giá ghế thường.',
            'gia_ve_doi.required' => 'Nhập giá ghế đôi.',
        ]);

        $data['dinh_dang'] = ($data['dinh_dang'] ?? null) ?: '2D';
        $data['ngon_ngu_hien_thi'] = ($data['ngon_ngu_hien_thi'] ?? null) ?: 'Phụ đề Việt';
        $data['ngay_chieu'] = Carbon::parse($data['ngay_chieu'])->format('Y-m-d');

        $batDau = Carbon::parse($data['ngay_chieu'] . ' ' . $data['gio_bat_dau']);
        $ketThuc = Carbon::parse($data['ngay_chieu'] . ' ' . $data['gio_ket_thuc']);

        if ($ketThuc->lte($batDau)) {
            throw ValidationException::withMessages(['gio_ket_thuc' => 'Giờ kết thúc phải sau giờ bắt đầu.']);
        }

        return $data;
    }

    private function kiemTraTrangThaiTaiThoiDiemLuu(array $data): void
    {
        $phim = Phim::findOrFail($data['phim_id']);
        $phong = PhongChieu::with('chiNhanh')->findOrFail($data['phong_chieu_id']);

        if (! in_array($phim->trang_thai, self::TRANG_THAI_PHIM_CHO_PHEP, true)) {
            throw ValidationException::withMessages(['phim_id' => 'Phim này không còn ở trạng thái được lập suất.']);
        }

        if ($phong->trang_thai !== 'hoat_dong') {
            throw ValidationException::withMessages(['phong_chieu_id' => 'Phòng chiếu đang bảo trì, không thể tạo suất.']);
        }

        if ($phong->chiNhanh?->trang_thai !== 'hoat_dong') {
            throw ValidationException::withMessages(['phong_chieu_id' => 'Chi nhánh đang tạm ngừng, không thể tạo suất.']);
        }
    }

    private function kiemTraTrungLich(array $data, SuatChieuKhaDungService $khaDungService, ?int $boQuaSuatChieuId = null): void
    {
        $suatTrung = $khaDungService->suatChieuBiTrung(
            (int) $data['phong_chieu_id'],
            $data['ngay_chieu'],
            $data['gio_bat_dau'],
            $data['gio_ket_thuc'],
            $boQuaSuatChieuId
        );

        if (! $suatTrung) {
            return;
        }

        $tenPhim = $suatTrung->phim?->ten_phim ?: 'phim khác';
        $gioBatDau = Carbon::parse($suatTrung->gio_bat_dau)->format('H:i');
        $gioKetThuc = Carbon::parse($suatTrung->gio_ket_thuc)->format('H:i');

        throw ValidationException::withMessages([
            'gio_bat_dau' => 'Trùng với suất ' . $gioBatDau . ' - ' . $gioKetThuc . ' cua "' . $tenPhim . '".',
        ]);
    }

    private function chanDoiTruongDaKhoa(SuatChieu $suatChieu, array $data): void
    {
        foreach (self::TRUONG_KHOA_KHI_CO_VE as $field) {
            $giaTriCu = $this->chuanHoaGiaTriKhoa($field, $suatChieu->{$field});
            $giaTriMoi = $this->chuanHoaGiaTriKhoa($field, $data[$field] ?? null);

            if ($giaTriCu !== $giaTriMoi) {
                throw ValidationException::withMessages([
                    $field => 'Suất chiếu đã có vé, không thể đổi phim, phòng, ngày hoặc giờ chiếu.',
                ]);
            }
        }
    }

    private function chuanHoaGiaTriKhoa(string $field, mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($field === 'ngay_chieu') {
            return Carbon::parse($value)->format('Y-m-d');
        }

        if (in_array($field, ['gio_bat_dau', 'gio_ket_thuc'], true)) {
            return Carbon::parse($value)->format('H:i');
        }

        return (string) $value;
    }

    private function suatChieuBiKhoaSua(SuatChieu $suatChieu): bool
    {
        return $suatChieu->ves()->exists()
            || $this->trangThaiThoiGianSuatChieu($suatChieu) === 'dang_chieu';
    }

    private function trangThaiThoiGianSuatChieu(SuatChieu $suatChieu): string
    {
        [$batDau, $ketThuc] = $this->khoangThoiGianSuatChieu($suatChieu);
        $now = Carbon::now('Asia/Ho_Chi_Minh');

        if ($now->lt($batDau)) {
            return 'sap_chieu';
        }

        if ($now->lte($ketThuc)) {
            return 'dang_chieu';
        }

        return 'da_chieu_xong';
    }

    private function khoangThoiGianSuatChieu(SuatChieu $suatChieu): array
    {
        $ngay = Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d');
        $batDau = Carbon::parse($ngay . ' ' . $suatChieu->gio_bat_dau, 'Asia/Ho_Chi_Minh');
        $ketThuc = Carbon::parse($ngay . ' ' . $suatChieu->gio_ket_thuc, 'Asia/Ho_Chi_Minh');

        if ($ketThuc->lte($batDau)) {
            $ketThuc->addDay();
        }

        return [$batDau, $ketThuc];
    }
}
