<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChiNhanh;
use App\Models\Ghe;
use App\Models\KhuVuc;
use App\Models\PhongChieu;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChiNhanhController extends Controller
{
    private const TRANG_THAI = [
        'hoat_dong' => 'Hoạt động',
        'tam_ngung' => 'Tạm ngưng',
    ];

    private const KHU_VUC_MAC_DINH = [
        'Hai Chau',
        'Thanh Khe',
        'Son Tra',
        'Ngu Hanh Son',
        'Cam Le',
        'Lien Chieu',
    ];

    public function index(Request $request): View
    {
        $this->taoKhuVucMacDinh();

        $query = ChiNhanh::with('khuVuc')->withCount('phongChieus')->orderBy('id');

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('ten_chi_nhanh', 'like', '%' . $request->keyword . '%')
                    ->orWhere('dia_chi', 'like', '%' . $request->keyword . '%')
                    ->orWhere('so_dien_thoai', 'like', '%' . $request->keyword . '%');
            });
        }

        if ($request->filled('khu_vuc_id')) {
            $query->where('khu_vuc_id', $request->khu_vuc_id);
        }

        if ($request->filled('trang_thai')) {
            $query->where('trang_thai', $request->trang_thai);
        }

        return view('admin.chi_nhanh.index', [
            'chiNhanhs' => $query->paginate(10)->withQueryString(),
            'tongSoChiNhanh' => ChiNhanh::count(),
            'khuVucs' => $this->khuVucs(),
            'trangThais' => self::TRANG_THAI,
        ]);
    }

    public function create(): View
    {
        $this->taoKhuVucMacDinh();

        return view('admin.chi_nhanh.form', $this->duLieuForm([
            'chiNhanh' => new ChiNhanh(['trang_thai' => 'hoat_dong']),
            'action' => route('admin.chinhanh.store'),
            'method' => 'POST',
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateData($request);
        $phongs = $this->layCauHinhPhong($request);
        unset($data['phongs_json']);

        DB::transaction(function () use ($data, $phongs) {
            $chiNhanh = ChiNhanh::create($data);
            $this->dongBoPhong($chiNhanh, $phongs);
        });

        return redirect()->route('admin.chinhanh.index')->with('thongbao', 'Đã thêm chi nhánh.');
    }

    public function edit(ChiNhanh $chiNhanh): View
    {
        $this->taoKhuVucMacDinh();
        $chiNhanh->load('phongChieus.ghes');

        return view('admin.chi_nhanh.form', $this->duLieuForm([
            'chiNhanh' => $chiNhanh,
            'action' => route('admin.chinhanh.update', $chiNhanh),
            'method' => 'PUT',
        ]));
    }

    public function update(Request $request, ChiNhanh $chiNhanh): RedirectResponse
    {
        $data = $this->validateData($request);
        $phongs = $this->layCauHinhPhong($request);
        unset($data['phongs_json']);

        $ketQuaDongBo = DB::transaction(function () use ($chiNhanh, $data, $phongs) {
            $chiNhanh->update($data);

            return $this->dongBoPhong($chiNhanh, $phongs);
        });

        if ($ketQuaDongBo['noi_dung'] !== '') {
            return redirect()
                ->route('admin.chinhanh.edit', $chiNhanh)
                ->with('canhBaoPhong', $ketQuaDongBo['chi_tiet'])
                ->with('anThongBaoChung', true);
        }

        return redirect()
            ->route('admin.chinhanh.edit', $chiNhanh)
            ->with('thongbao', 'Đã cập nhật chi nhánh.');
    }

    public function destroy(ChiNhanh $chiNhanh): RedirectResponse
    {
        $chiNhanh->load('phongChieus.suatChieus', 'phongChieus.ghes.ves');

        $daCoNghiepVu = $chiNhanh->phongChieus->contains(
            fn (PhongChieu $phong) => $this->phongCoSuatChuaQuaGio($phong)
        );

        if ($daCoNghiepVu) {
            return back()->withErrors(['loi' => 'Không thể xóa chi nhánh đang có suất chiếu hoặc sắp có suất chiếu.']);
        }

        $chiNhanh->delete();

        return redirect()->route('admin.chinhanh.index')->with('thongbao', 'Đã xóa chi nhánh.');
    }

    private function duLieuForm(array $data): array
    {
        return array_merge($data, [
            'khuVucs' => $this->khuVucs(),
            'trangThais' => self::TRANG_THAI,
        ]);
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'khu_vuc_id' => ['nullable', 'exists:khu_vuc,id'],
            'ten_chi_nhanh' => ['required', 'string', 'max:255'],
            'dia_chi' => ['required', 'string', 'max:255'],
            'so_dien_thoai' => ['nullable', 'string', 'max:15'],
            'trang_thai' => ['required', 'in:hoat_dong,tam_ngung'],
            'phongs_json' => ['required', 'string'],
        ], [
            'ten_chi_nhanh.required' => 'Nhập tên chi nhánh.',
            'dia_chi.required' => 'Nhập địa chỉ chi nhánh.',
            'phongs_json.required' => 'Thêm ít nhất 1 phòng chiếu.',
        ]);
    }

    private function khuVucs()
    {
        return KhuVuc::where('trang_thai', true)->orderBy('ten_khu_vuc')->get();
    }

    private function taoKhuVucMacDinh(): void
    {
        foreach (self::KHU_VUC_MAC_DINH as $tenKhuVuc) {
            KhuVuc::firstOrCreate(
                ['slug' => Str::slug($tenKhuVuc)],
                [
                    'ten_khu_vuc' => $tenKhuVuc,
                    'mo_ta' => 'Khu vuc rap tai ' . $tenKhuVuc,
                    'trang_thai' => true,
                ]
            );
        }
    }

    private function layCauHinhPhong(Request $request): array
    {
        $phongs = json_decode($request->input('phongs_json', '[]'), true);

        if (! is_array($phongs) || $phongs === []) {
            throw ValidationException::withMessages(['phongs_json' => 'Thêm ít nhất 1 phòng chiếu.']);
        }

        return collect($phongs)->map(function ($phong, int $index) {
            $tenPhong = trim((string) ($phong['ten_phong'] ?? ''));
            $soDoGhe = $this->chuanHoaSoDoGhe($phong);

            if ($tenPhong === '') {
                throw ValidationException::withMessages(['phongs_json' => 'Nhập tên phòng thứ ' . ($index + 1) . '.']);
            }

            if (! $this->coGheTrongSoDo($soDoGhe)) {
                throw ValidationException::withMessages(['phongs_json' => 'Cau hinh it nhat 1 ghe cho phong thu ' . ($index + 1) . '.']);
            }

            return [
                'id' => isset($phong['id']) ? (int) $phong['id'] : null,
                'ten_phong' => $tenPhong,
                'so_do_ghe' => $soDoGhe,
            ];
        })->values()->all();
    }

    private function dongBoPhong(ChiNhanh $chiNhanh, array $phongs): array
    {
        $chiNhanh->load('phongChieus.suatChieus', 'phongChieus.ghes.ves');
        $phongHienCo = $chiNhanh->phongChieus->keyBy('id');
        $idsGiuLai = collect($phongs)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        $canhBao = [];
        $chiTietCanhBao = [];

        foreach ($phongHienCo as $phong) {
            if (in_array((int) $phong->id, $idsGiuLai, true)) {
                continue;
            }

            if ($this->phongDaCoNghiepVu($phong)) {
                $canhBao[] = 'Không xóa được ' . $phong->ten_phong . ' vì còn suất đang chiếu hoặc sắp chiếu.';
                $chiTietCanhBao[] = $this->chiTietChanXoaPhong($chiNhanh, $phong);
                continue;
            }

            $phong->delete();
        }

        foreach ($phongs as $cauHinh) {
            $phong = $cauHinh['id'] ? $phongHienCo->get($cauHinh['id']) : null;

            if (! $phong) {
                $phong = PhongChieu::create([
                    'chi_nhanh_id' => $chiNhanh->id,
                    'ten_phong' => $cauHinh['ten_phong'],
                    'suc_chua' => $this->tinhSucChua($cauHinh),
                    'so_do_ghe' => $cauHinh['so_do_ghe'],
                    'trang_thai' => 'hoat_dong',
                ]);
                $this->dongBoGhe($phong, $cauHinh);
                continue;
            }

            if ($this->phongCoSuatChuaQuaGio($phong)) {
                $phong->update(['ten_phong' => $cauHinh['ten_phong']]);

                if ($this->soDoGheDaThayDoi($phong, $cauHinh)) {
                    $canhBao[] = 'Không thể sửa sơ đồ ' . $phong->ten_phong . ' vì còn suất chiếu chưa qua giờ.';
                    $chiTietCanhBao[] = $this->chiTietPhongBiKhoa($chiNhanh, $phong, 'Không thể sửa sơ đồ phòng');
                }

                continue;
            }

            $soDoDaThayDoi = $this->soDoGheDaThayDoi($phong, $cauHinh);

            if (! $soDoDaThayDoi) {
                $phong->update(['ten_phong' => $cauHinh['ten_phong']]);
                continue;
            }

            $phong->update([
                'ten_phong' => $cauHinh['ten_phong'],
                'suc_chua' => $this->tinhSucChua($cauHinh),
                'so_do_ghe' => $cauHinh['so_do_ghe'],
            ]);

            if ($soDoDaThayDoi) {
                $this->dongBoGhe($phong, $cauHinh);
            }
        }

        return [
            'noi_dung' => implode(' ', array_unique($canhBao)),
            'chi_tiet' => $chiTietCanhBao,
        ];
    }

    private function dongBoGhe(PhongChieu $phong, array $cauHinh): void
    {
        $phong->ghes()->delete();

        foreach ($cauHinh['so_do_ghe'] as $hangIndex => $hangGhe) {
            $hang = chr(65 + $hangIndex);
            $soGhe = 1;

            foreach ($hangGhe as $ghe) {
                $loaiGhe = $ghe['loai_ghe'];
                if ($loaiGhe === 'bi_an') {
                    continue;
                }

                $kyHieu = $hang . $soGhe;

                if ($loaiGhe !== 'trong') {
                    Ghe::create([
                        'phong_chieu_id' => $phong->id,
                        'ky_hieu_ghe' => $kyHieu,
                        'loai_ghe' => $loaiGhe,
                        'gia_them' => 0,
                    ]);

                    $soGhe++;
                }
            }
        }
    }

    private function dongBoGheAnToan(PhongChieu $phong, array $cauHinh): array
    {
        $phong->loadMissing('ghes.ves');
        $gheHienCo = $phong->ghes->keyBy('ky_hieu_ghe');
        $gheTheoSoDo = $this->danhSachGheTheoSoDo($cauHinh['so_do_ghe']);
        $gheKhongTheXoa = [];

        foreach ($gheTheoSoDo as $kyHieu => $loaiGhe) {
            $ghe = $gheHienCo->get($kyHieu);

            if ($ghe) {
                if ($ghe->loai_ghe !== $loaiGhe) {
                    $ghe->update(['loai_ghe' => $loaiGhe]);
                }
                continue;
            }

            Ghe::create([
                'phong_chieu_id' => $phong->id,
                'ky_hieu_ghe' => $kyHieu,
                'loai_ghe' => $loaiGhe,
                'gia_them' => 0,
            ]);
        }

        foreach ($gheHienCo as $kyHieu => $ghe) {
            if (array_key_exists($kyHieu, $gheTheoSoDo)) {
                continue;
            }

            if ($ghe->ves->isNotEmpty()) {
                $gheKhongTheXoa[] = $kyHieu;
                continue;
            }

            $ghe->delete();
        }

        $phong->refresh();
        $phong->load('ghes');
        $phong->update([
            'suc_chua' => $phong->ghes->sum(fn (Ghe $ghe) => $ghe->loai_ghe === 'doi' ? 2 : 1),
        ]);

        sort($gheKhongTheXoa, SORT_NATURAL);

        return $gheKhongTheXoa;
    }

    private function chuanHoaSoDoGhe(array $phong): array
    {
        if (isset($phong['so_do_ghe']) && is_array($phong['so_do_ghe'])) {
            return collect($phong['so_do_ghe'])
                ->take(26)
                ->map(function ($hang) {
                    if (! is_array($hang)) {
                        return [];
                    }

                    return collect($hang)
                        ->take(60)
                        ->map(function ($ghe) {
                            $loaiGhe = $ghe['loai_ghe'] ?? $ghe['type'] ?? 'trong';

                            if (! in_array($loaiGhe, ['trong', 'thuong', 'doi', 'bi_an'], true)) {
                                $loaiGhe = 'trong';
                            }

                            return ['loai_ghe' => $loaiGhe];
                        })
                        ->filter()
                        ->values()
                        ->all();
                })
                ->values()
                ->all();
        }

        $soHang = (int) ($phong['so_hang'] ?? 0);
        $soGheMoiHang = (int) ($phong['so_ghe_moi_hang'] ?? 0);

        if ($soHang < 1 || $soHang > 26 || $soGheMoiHang < 1 || $soGheMoiHang > 50) {
            return [];
        }

        return array_fill(0, $soHang, array_fill(0, $soGheMoiHang, ['loai_ghe' => 'trong']));
    }

    private function tinhSucChua(array $cauHinh): int
    {
        return collect($cauHinh['so_do_ghe'])
            ->flatten(1)
            ->sum(function ($ghe) {
                return match ($ghe['loai_ghe'] ?? 'trong') {
                    'doi' => 2,
                    'thuong' => 1,
                    default => 0,
                };
            });
    }

    private function coGheTrongSoDo(array $soDoGhe): bool
    {
        return collect($soDoGhe)
            ->flatten(1)
            ->contains(fn ($ghe) => ! in_array(($ghe['loai_ghe'] ?? 'trong'), ['trong', 'bi_an'], true));
    }

    private function phongDaCoNghiepVu(PhongChieu $phong): bool
    {
        return $this->phongCoSuatChuaQuaGio($phong);
    }

    private function phongCoSuatChuaQuaGio(PhongChieu $phong): bool
    {
        return $phong->suatChieus->contains(fn ($suatChieu) => $this->suatChieuChuaQuaGio($suatChieu));
    }

    private function suatChieuChuaQuaGio($suatChieu): bool
    {
        return in_array($this->trangThaiThoiGianSuatChieu($suatChieu), ['dang_chieu', 'sap_chieu'], true);
    }

    private function chiTietChanXoaPhong(ChiNhanh $chiNhanh, PhongChieu $phong): array
    {
        return $this->chiTietPhongBiKhoa($chiNhanh, $phong, 'Không thể xóa phòng');
    }

    private function chiTietPhongBiKhoa(ChiNhanh $chiNhanh, PhongChieu $phong, string $tieuDe): array
    {
        $suats = $phong->suatChieus
            ->groupBy(fn ($suatChieu) => Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d'))
            ->map(function ($suatsTheoNgay, string $ngayChieu) use ($chiNhanh) {
                $daChieuXong = $suatsTheoNgay->filter(fn ($suatChieu) => $this->trangThaiThoiGianSuatChieu($suatChieu) === 'da_chieu_xong')->count();
                $dangChieu = $suatsTheoNgay->filter(fn ($suatChieu) => $this->trangThaiThoiGianSuatChieu($suatChieu) === 'dang_chieu')->count();
                $sapChieu = $suatsTheoNgay->filter(fn ($suatChieu) => $this->trangThaiThoiGianSuatChieu($suatChieu) === 'sap_chieu')->count();

                return [
                    'ngay' => Carbon::parse($ngayChieu)->format('d/m/Y'),
                    'da_chieu_xong' => $daChieuXong,
                    'dang_chieu' => $dangChieu,
                    'sap_chieu' => $sapChieu,
                    'dang_khoa' => $dangChieu + $sapChieu,
                    'url' => route('admin.suatchieu.chinhanh', [
                        'chiNhanh' => $chiNhanh->id,
                        'ngay_chieu' => $ngayChieu,
                    ]),
                ];
            })
            ->filter(fn ($thongKe) => $thongKe['dang_khoa'] > 0)
            ->values()
            ->all();

        return [
            'tieu_de' => $tieuDe,
            'phong' => $phong->ten_phong,
            'co_ve' => $phong->ghes->contains(fn (Ghe $ghe) => $ghe->ves->isNotEmpty()),
            'suats' => $suats,
        ];
    }

    private function trangThaiThoiGianSuatChieu($suatChieu): string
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

    private function khoangThoiGianSuatChieu($suatChieu): array
    {
        $ngay = Carbon::parse($suatChieu->ngay_chieu)->format('Y-m-d');
        $batDau = Carbon::parse($ngay . ' ' . $suatChieu->gio_bat_dau, 'Asia/Ho_Chi_Minh');
        $ketThuc = Carbon::parse($ngay . ' ' . $suatChieu->gio_ket_thuc, 'Asia/Ho_Chi_Minh');

        if ($ketThuc->lte($batDau)) {
            $ketThuc->addDay();
        }

        return [$batDau, $ketThuc];
    }

    private function soDoGheDaThayDoi(PhongChieu $phong, array $cauHinh): bool
    {
        // Compare with the same representation shown in the editor. Legacy
        // rooms may have VIP seats or stale capacity but no stored layout.
        $hienTai = $this->chuanHoaSoDoGhe(['so_do_ghe' => $phong->soDoGheChoTrinhSua()]);
        return $hienTai !== $cauHinh['so_do_ghe'];
    }

    private function danhSachGheHienTai(PhongChieu $phong): array
    {
        $danhSach = $phong->ghes
            ->mapWithKeys(fn (Ghe $ghe) => [$ghe->ky_hieu_ghe => $ghe->loai_ghe])
            ->all();

        ksort($danhSach, SORT_NATURAL);

        return $danhSach;
    }

    private function danhSachGheTheoSoDo(array $soDoGhe): array
    {
        $danhSach = [];

        foreach ($soDoGhe as $hangIndex => $hangGhe) {
            $hang = chr(65 + $hangIndex);
            $soGhe = 1;

            foreach ($hangGhe as $ghe) {
                $loaiGhe = $ghe['loai_ghe'] ?? 'trong';

                if ($loaiGhe === 'bi_an') {
                    continue;
                }

                if ($loaiGhe !== 'trong') {
                    $danhSach[$hang . $soGhe] = $loaiGhe;
                    $soGhe++;
                }
            }
        }

        ksort($danhSach, SORT_NATURAL);

        return $danhSach;
    }
}
