<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BankLinkController;
use App\Http\Controllers\BaoPhongPaymentController;
use App\Http\Controllers\DatBaoPhongController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PhimController;
use App\Http\Controllers\DatVeController;
use App\Http\Controllers\DanhGiaController;
use App\Http\Controllers\XemSauController;
use App\Http\Controllers\Admin\ChiNhanhController as AdminChiNhanhController;
use App\Http\Controllers\Admin\ComboDichVuController as AdminComboDichVuController;
use App\Http\Controllers\Admin\DanhGiaController as AdminDanhGiaController;
use App\Http\Controllers\Admin\HangKhachHangController as AdminHangKhachHangController;
use App\Http\Controllers\Admin\PhimController as AdminPhimController;
use App\Http\Controllers\Admin\QuanLyVeController as AdminQuanLyVeController;
use App\Http\Controllers\Admin\SuatChieuController as AdminSuatChieuController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\TaiKhoanController as AdminTaiKhoanController;
use App\Http\Controllers\Admin\ThongKeController as AdminThongKeController;
use App\Http\Controllers\Admin\VeGiamGiaController as AdminVeGiamGiaController;
use App\Http\Controllers\Staff\CaCuaToiController;
use App\Http\Controllers\Staff\BanVeController;
use App\Http\Controllers\Staff\BaoPhongController as StaffBaoPhongController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\DichVuController;
use App\Http\Controllers\Staff\KyThuatController;
use App\Http\Controllers\Staff\LoginController;
use App\Http\Controllers\Staff\NhatKyDangNhapController;
use App\Http\Controllers\Staff\NhatKyThaoTacController;
use App\Http\Controllers\Staff\SuatChieuController as ManagerSuatChieuController;
use App\Http\Controllers\Staff\PhanCaController;
use App\Http\Controllers\Staff\QuanLyBaoTriController;
use App\Http\Controllers\Staff\QuanLyNhanVienController;
use App\Http\Controllers\Staff\SoatVeController;
use App\Http\Controllers\Staff\ThuNganController;
use App\Models\ChiNhanh;
use App\Models\KhuVuc;
use App\Models\SuatChieu;
use Carbon\Carbon;

Route::get('/staff/login', [LoginController::class, 'showLoginForm'])->middleware('staff.active')->name('staff.login');
Route::post('/staff/login', [LoginController::class, 'login']);
Route::get('/staff/logout', [LoginController::class, 'confirmLogout'])->name('staff.logout.confirm');
Route::post('/staff/logout', [LoginController::class, 'logout'])->name('staff.logout');

Route::middleware(['auth:staff', 'staff.active'])->group(function () {
    Route::post('/staff/session/activity', fn () => response()->noContent())->name('staff.session.activity');
    Route::get('/staff/dashboard', [LoginController::class, 'dashboard'])->name('staff.dashboard');
    Route::post('/staff/tiep-tuc', [LoginController::class, 'tiepTuc'])->name('staff.continue');
    Route::get('/staff/vai-tro/{vaiTro}', [LoginController::class, 'roleHome'])->name('staff.role.home');
    Route::get('/staff/thong-bao', [\App\Http\Controllers\Staff\ThongBaoController::class, 'index'])->name('staff.thongbao.index');
    Route::patch('/staff/thong-bao/{id}/doc', [\App\Http\Controllers\Staff\ThongBaoController::class, 'doc'])->name('staff.thongbao.doc');
    Route::post('/staff/ca-cua-toi/{phanCa}/ghi-nhan', [CaCuaToiController::class, 'ghiNhan'])->name('staff.ca.ghinhan');
    Route::post('/staff/ca-cua-toi/{phanCa}/yeu-cau', [\App\Http\Controllers\Staff\YeuCauCaController::class, 'gui'])->name('staff.ca.yeucau');
    Route::get('/staff/ca-cua-toi', [CaCuaToiController::class, 'index'])->name('staff.ca_cua_toi');

    Route::get('/staff/chu', [StaffDashboardController::class, 'chu'])->middleware('staff.role:chu')->name('staff.chu');
    Route::get('/staff/quan-ly', [StaffDashboardController::class, 'quanLy'])->middleware(['staff.role:quan_ly', 'manager.branch'])->name('staff.quan_ly');
    Route::middleware(['staff.role:quan_ly', 'manager.branch'])->prefix('staff/quan-ly')->name('staff.quanly.')->group(function () {
        Route::get('/sao-chep-lich/{loai}', [\App\Http\Controllers\Staff\SaoChepLichController::class, 'xem'])
            ->whereIn('loai', ['suat-chieu', 'ca-lam'])->name('saochep.xem');
        Route::post('/sao-chep-lich/{loai}', [\App\Http\Controllers\Staff\SaoChepLichController::class, 'luu'])
            ->whereIn('loai', ['suat-chieu', 'ca-lam'])->name('saochep.luu');
        Route::get('/bao-phong', [StaffBaoPhongController::class, 'index'])->name('baophong.index');
        Route::get('/bao-phong/{datBaoPhong}', [StaffBaoPhongController::class, 'show'])->name('baophong.show');
        Route::post('/bao-phong/{datBaoPhong}/bao-gia', [StaffBaoPhongController::class, 'baoGia'])->name('baophong.baogia');
        Route::post('/bao-phong/{datBaoPhong}/trang-thai', [StaffBaoPhongController::class, 'trangThai'])->name('baophong.trangthai');
        Route::post('/bao-phong/{datBaoPhong}/doi-soat', [StaffBaoPhongController::class, 'doiSoat'])->name('baophong.doisoat');
        Route::get('/chot-ca-thu-ngan', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'danhSach'])->name('chotca.index');
        Route::get('/chot-ca-thu-ngan/{phanCa}', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'xem'])->name('chotca.show');
        Route::post('/chot-ca-thu-ngan/{phanCa}/xac-nhan', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'xacNhan'])->name('chotca.xacnhan');
        Route::get('/suat-chieu', [ManagerSuatChieuController::class, 'index'])->name('suatchieu.index');
        Route::get('/suat-chieu/them-moi', [ManagerSuatChieuController::class, 'themMoi'])->name('suatchieu.themmoi');
        Route::post('/suat-chieu', [ManagerSuatChieuController::class, 'luu'])->name('suatchieu.luu');
        Route::get('/nhan-su', [\App\Http\Controllers\Staff\NhanSuController::class, 'index'])->name('nhansu');
        Route::get('/yeu-cau-ca', [\App\Http\Controllers\Staff\YeuCauCaController::class, 'index'])->name('yeucau.index');
        Route::post('/yeu-cau-ca/{yeuCau}/duyet', [\App\Http\Controllers\Staff\YeuCauCaController::class, 'duyet'])->name('yeucau.duyet');
        Route::get('/lich-tuan', [PhanCaController::class, 'tuan'])->name('phanca.tuan');
        Route::get('/thong-bao/da-gui', [\App\Http\Controllers\Staff\ThongBaoController::class, 'daGui'])->name('thongbao.dagui');
        Route::get('/thong-ke', [StaffDashboardController::class, 'thongKe'])->name('thongke');
        Route::get('/nhat-ky-dang-nhap', [NhatKyDangNhapController::class, 'index'])->name('nhatky');
        Route::get('/lich-su-thay-doi', [NhatKyThaoTacController::class, 'index'])->name('lichsu');
        Route::get('/phong-su-co', [QuanLyBaoTriController::class, 'danhSach'])->name('baotri.danhsach');
        Route::post('/phong-su-co/{baoTri}/xac-nhan-tam-dung', [QuanLyBaoTriController::class, 'xacNhanTamDung'])->name('baotri.tamdung');
        Route::post('/phong-su-co/{baoTri}/tu-choi', [QuanLyBaoTriController::class, 'tuChoi'])->name('baotri.tuchoi');
        Route::post('/phong-su-co/{baoTri}/xac-nhan-mo-lai', [QuanLyBaoTriController::class, 'xacNhanMoLai'])->name('baotri.molai');

        Route::get('/nhan-vien', [QuanLyNhanVienController::class, 'danhSach'])->name('nhanvien.danhsach');
        Route::get('/nhan-vien/them-moi', [QuanLyNhanVienController::class, 'themMoi'])->name('nhanvien.themmoi');
        Route::post('/nhan-vien', [QuanLyNhanVienController::class, 'luu'])->name('nhanvien.luu');
        Route::get('/nhan-vien/{nhanVien}/sua', [QuanLyNhanVienController::class, 'sua'])->name('nhanvien.sua');
        Route::put('/nhan-vien/{nhanVien}', [QuanLyNhanVienController::class, 'capNhat'])->name('nhanvien.capnhat');
        Route::match(['post', 'patch'], '/nhan-vien/{nhanVien}/doi-trang-thai', [QuanLyNhanVienController::class, 'doiTrangThai'])->name('nhanvien.doitrangthai');

        Route::get('/thong-bao/tao', [\App\Http\Controllers\Staff\ThongBaoController::class, 'tao'])->name('thongbao.tao');
        Route::post('/thong-bao', [\App\Http\Controllers\Staff\ThongBaoController::class, 'gui'])->name('thongbao.gui');

        Route::get('/phan-ca', [PhanCaController::class, 'danhSach'])->name('phanca.danhsach');
        Route::get('/phan-ca/them-moi', [PhanCaController::class, 'themMoi'])->name('phanca.themmoi');
        Route::post('/phan-ca', [PhanCaController::class, 'luu'])->name('phanca.luu');
        Route::get('/phan-ca/{phanCa}/sua', [PhanCaController::class, 'sua'])->name('phanca.sua');
        Route::put('/phan-ca/{phanCa}', [PhanCaController::class, 'capNhat'])->name('phanca.capnhat');
        Route::delete('/phan-ca/{phanCa}', [PhanCaController::class, 'xoa'])->name('phanca.xoa');
    });
    Route::middleware(['staff.role:nhan_vien_ban_ve', 'staff.shift'])->prefix('staff/ban-ve')->name('staff.banve.')->group(function () {
        Route::get('/', [BanVeController::class, 'index'])->name('index');
        Route::get('/tra-cuu-khach', [BanVeController::class, 'traCuuKhach'])->name('tracuukhach');
        Route::get('/{suatChieu}/chon-ghe', [BanVeController::class, 'chonGhe'])->name('chonghe');
        Route::post('/{suatChieu}', [BanVeController::class, 'luu'])->name('luu');
        Route::get('/ve/{ve}', [BanVeController::class, 'chiTiet'])->name('chitiet');
        Route::post('/ve/{ve}/huy', [BanVeController::class, 'huy'])->name('huy');
    });

    Route::middleware('staff.role:thu_ngan')->prefix('staff/thu-ngan/chot-ca')->name('staff.thungan.chotca.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'danhSach'])->name('index');
        Route::get('/{phanCa}', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'xem'])->name('show');
        Route::post('/{phanCa}', [\App\Http\Controllers\Staff\ChotCaThuNganController::class, 'gui'])->name('gui');
    });
    Route::middleware(['staff.role:thu_ngan', 'staff.shift'])->prefix('staff/thu-ngan')->name('staff.thungan.')->group(function () {
        Route::get('/', [ThuNganController::class, 'index'])->name('index');
        Route::get('/bao-phong', [StaffBaoPhongController::class, 'thuNgan'])->name('baophong.index');
        Route::post('/bao-phong/{datBaoPhong}/xac-nhan', [StaffBaoPhongController::class, 'xacNhanThu'])->name('baophong.xacnhan');
        Route::get('/hoan-tien', [ThuNganController::class, 'danhSachHoanTien'])->name('hoantien.index');
        Route::post('/hoan-tien/{phieu}/nhan', [ThuNganController::class, 'nhanPhieuHoanTien'])->name('hoantien.nhan');
        Route::post('/hoan-tien/{phieu}/hoan-tat', [ThuNganController::class, 'hoanTatPhieuHoanTien'])->name('hoantien.hoantat');
        Route::post('/hoan-tien/{phieu}/tu-choi', [ThuNganController::class, 'tuChoiPhieuHoanTien'])->name('hoantien.tuchoi');
        Route::get('/hoan-tien/{phieu}/anh', [ThuNganController::class, 'taiAnhPhieuHoanTien'])->name('hoantien.anh');
        Route::get('/ve/{ve}/in', [ThuNganController::class, 'inVe'])->name('inve');
        Route::get('/{ve}', [ThuNganController::class, 'chiTiet'])->name('chitiet');
        Route::post('/{ve}/xac-nhan', [ThuNganController::class, 'xacNhan'])->name('xacnhan');
        Route::post('/{ve}/hoan-tien', [ThuNganController::class, 'hoanTien'])->name('hoantien');
        Route::post('/{ve}/huy', [ThuNganController::class, 'huy'])->name('huy');
    });
    Route::middleware(['staff.role:nhan_vien_dich_vu', 'staff.shift'])->group(function () {
        Route::get('/staff/dich-vu', [DichVuController::class, 'index'])->name('staff.dich_vu');
        Route::get('/staff/dich-vu/tra-cuu', [DichVuController::class, 'traCuu'])->name('staff.dichvu.tracuu');
        Route::post('/staff/dich-vu/don/{ve}/giao', [DichVuController::class, 'giaoNhieu'])->name('staff.dichvu.giaonhieu');
        Route::patch('/staff/dich-vu/{veCombo}/chuan-bi', [DichVuController::class, 'chuanBi'])->name('staff.dichvu.chuanbi');
        Route::match(['post', 'patch'], '/staff/dich-vu/{veCombo}/giao', [DichVuController::class, 'giao'])->name('staff.dichvu.giao');
    });
    Route::middleware(['staff.role:nhan_vien_soat_ve', 'staff.shift'])->group(function () {
        Route::post('/staff/soat-ve/quet', [SoatVeController::class, 'quet'])->name('staff.soatve.quet');
        Route::get('/staff/soat-ve', [SoatVeController::class, 'index'])->name('staff.soat_ve');
        Route::post('/staff/soat-ve/{ve}/xac-nhan', [SoatVeController::class, 'xacNhan'])->name('staff.soatve.xacnhan');
        Route::post('/staff/soat-ve/don/{donThanhToan}/xac-nhan', [SoatVeController::class, 'xacNhanDon'])->name('staff.soatve.xacnhandon');
    });
    Route::middleware(['staff.role:ky_thuat_vien', 'staff.shift'])->group(function () {
        Route::get('/staff/ky-thuat', [KyThuatController::class, 'index'])->name('staff.ky_thuat');
        Route::get('/staff/ky-thuat/bao-loi', [KyThuatController::class, 'tao'])->name('staff.kythuat.tao');
        Route::post('/staff/ky-thuat/bao-loi', [KyThuatController::class, 'luu'])->name('staff.kythuat.luu');
        Route::match(['post', 'patch'], '/staff/ky-thuat/{baoTri}/trang-thai', [KyThuatController::class, 'capNhatTrangThai'])->name('staff.kythuat.trangthai');
    });

    Route::prefix('admin')->name('admin.')->middleware('staff.role:admin')->group(function () {
        Route::get('/thong-ke', [AdminThongKeController::class, 'index'])->name('thongke.index');
        Route::get('/nhat-ky', [\App\Http\Controllers\Admin\NhatKyQuanTriController::class, 'index'])->name('nhatky.index');

        Route::get('/tag', [AdminTagController::class, 'index'])->name('tag.index');
        Route::post('/tag', [AdminTagController::class, 'store'])->name('tag.store');
        Route::put('/tag/{tag}', [AdminTagController::class, 'update'])->name('tag.update');
        Route::delete('/tag/{tag}', [AdminTagController::class, 'destroy'])->name('tag.destroy');

        Route::get('/danh-gia', [AdminDanhGiaController::class, 'index'])->name('danhgia.index');
        Route::patch('/danh-gia/{danhGia}/an-hien', [AdminDanhGiaController::class, 'toggle'])->name('danhgia.toggle');
        Route::delete('/danh-gia/{danhGia}', [AdminDanhGiaController::class, 'destroy'])->name('danhgia.destroy');

        Route::get('/phim', [AdminPhimController::class, 'index'])->name('phim.index');
        Route::get('/phim/them-moi', [AdminPhimController::class, 'create'])->name('phim.create');
        Route::post('/phim', [AdminPhimController::class, 'store'])->name('phim.store');
        Route::get('/phim/{phim}/sua', [AdminPhimController::class, 'edit'])->name('phim.edit');
        Route::put('/phim/{phim}', [AdminPhimController::class, 'update'])->name('phim.update');
        Route::delete('/phim/{phim}', [AdminPhimController::class, 'destroy'])->name('phim.destroy');

        Route::get('/combo', [AdminComboDichVuController::class, 'index'])->name('combo.index');
        Route::get('/combo/them-moi', [AdminComboDichVuController::class, 'create'])->name('combo.create');
        Route::post('/combo', [AdminComboDichVuController::class, 'store'])->name('combo.store');
        Route::get('/combo/{combo}/sua', [AdminComboDichVuController::class, 'edit'])->name('combo.edit');
        Route::put('/combo/{combo}', [AdminComboDichVuController::class, 'update'])->name('combo.update');
        Route::delete('/combo/{combo}', [AdminComboDichVuController::class, 'destroy'])->name('combo.destroy');

        Route::get('/hang-khach-hang', [AdminHangKhachHangController::class, 'index'])->name('hang.index');
        Route::get('/hang-khach-hang/them-moi', [AdminHangKhachHangController::class, 'create'])->name('hang.create');
        Route::post('/hang-khach-hang', [AdminHangKhachHangController::class, 'store'])->name('hang.store');
        Route::get('/hang-khach-hang/{hang}/sua', [AdminHangKhachHangController::class, 'edit'])->name('hang.edit');
        Route::put('/hang-khach-hang/{hang}', [AdminHangKhachHangController::class, 'update'])->name('hang.update');
        Route::delete('/hang-khach-hang/{hang}', [AdminHangKhachHangController::class, 'destroy'])->name('hang.destroy');

        Route::get('/ma-giam-gia', [AdminVeGiamGiaController::class, 'index'])->name('magiamgia.index');
        Route::get('/ma-giam-gia/them-moi', [AdminVeGiamGiaController::class, 'create'])->name('magiamgia.create');
        Route::post('/ma-giam-gia', [AdminVeGiamGiaController::class, 'store'])->name('magiamgia.store');
        Route::get('/ma-giam-gia/{maGiamGia}/sua', [AdminVeGiamGiaController::class, 'edit'])->name('magiamgia.edit');
        Route::put('/ma-giam-gia/{maGiamGia}', [AdminVeGiamGiaController::class, 'update'])->name('magiamgia.update');
        Route::delete('/ma-giam-gia/{maGiamGia}', [AdminVeGiamGiaController::class, 'destroy'])->name('magiamgia.destroy');

        Route::get('/ve', [AdminQuanLyVeController::class, 'index'])->name('ve.index');
        Route::get('/ve/{ve}', [AdminQuanLyVeController::class, 'show'])->name('ve.show');
        Route::post('/ve/{ve}/huy-dac-cach', [AdminQuanLyVeController::class, 'huyDacCach'])->name('ve.huydaccach');

        Route::get('/tai-khoan', [AdminTaiKhoanController::class, 'index'])->name('taikhoan.index');
        Route::get('/tai-khoan/them-moi', [AdminTaiKhoanController::class, 'create'])->name('taikhoan.create');
        Route::post('/tai-khoan', [AdminTaiKhoanController::class, 'store'])->name('taikhoan.store');
        Route::get('/tai-khoan/{loai}/{id}/sua', [AdminTaiKhoanController::class, 'edit'])->name('taikhoan.edit');
        Route::put('/tai-khoan/{loai}/{id}', [AdminTaiKhoanController::class, 'update'])->name('taikhoan.update');
        Route::delete('/tai-khoan/{loai}/{id}', [AdminTaiKhoanController::class, 'destroy'])->name('taikhoan.destroy');

        Route::get('/chi-nhanh', [AdminChiNhanhController::class, 'index'])->name('chinhanh.index');
        Route::get('/chi-nhanh/them-moi', [AdminChiNhanhController::class, 'create'])->name('chinhanh.create');
        Route::post('/chi-nhanh', [AdminChiNhanhController::class, 'store'])->name('chinhanh.store');
        Route::get('/chi-nhanh/{chiNhanh}/sua', [AdminChiNhanhController::class, 'edit'])->name('chinhanh.edit');
        Route::put('/chi-nhanh/{chiNhanh}', [AdminChiNhanhController::class, 'update'])->name('chinhanh.update');
        Route::delete('/chi-nhanh/{chiNhanh}', [AdminChiNhanhController::class, 'destroy'])->name('chinhanh.destroy');

        Route::get('/suat-chieu', [AdminSuatChieuController::class, 'index'])->name('suatchieu.index');
        Route::get('/suat-chieu/them-moi', [AdminSuatChieuController::class, 'create'])->name('suatchieu.create');
        Route::post('/suat-chieu', [AdminSuatChieuController::class, 'store'])->name('suatchieu.store');
        Route::delete('/suat-chieu/xoa-nhanh', [AdminSuatChieuController::class, 'bulkDestroy'])->name('suatchieu.bulk_destroy');
        Route::get('/suat-chieu/suat/{suatChieu}/sua', [AdminSuatChieuController::class, 'edit'])->name('suatchieu.edit');
        Route::put('/suat-chieu/suat/{suatChieu}', [AdminSuatChieuController::class, 'update'])->name('suatchieu.update');
        Route::delete('/suat-chieu/suat/{suatChieu}', [AdminSuatChieuController::class, 'destroy'])->name('suatchieu.destroy');
        Route::get('/suat-chieu/{chiNhanh}/sua', [AdminSuatChieuController::class, 'chiNhanh'])->name('suatchieu.chinhanh');
    });
});

Route::get('/', function () {
    $phimsDangChieu = \App\Models\Phim::trongDanhMuc()->with('tags')
        ->whereIn('trang_thai', ['dang_chieu', 'sap_chieu'])
        ->latest()
        ->take(6)
        ->get();

    return view('welcome', compact('phimsDangChieu'));
});

Route::get('/dashboard', function () {
    return redirect('/');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/bank-link/otp', [BankLinkController::class, 'send'])
        ->middleware('throttle:10,1,bank-link-send')->name('profile.bank-link.otp');
    Route::post('/profile/bank-link', [BankLinkController::class, 'confirm'])->name('profile.bank-link.confirm');
});

require __DIR__.'/auth.php';

Route::prefix('dat-bao-phong')->name('baophong.')->group(function () {
    Route::get('/', [DatBaoPhongController::class, 'create'])->name('create');
    Route::post('/', [DatBaoPhongController::class, 'store'])->middleware('throttle:5,1')->name('store');
    Route::get('/cua-toi', [DatBaoPhongController::class, 'index'])->middleware('auth')->name('index');
    Route::get('/ket-qua-thanh-toan', [BaoPhongPaymentController::class, 'ketQua'])->name('payment.return');
    Route::get('/{datBaoPhong}', [DatBaoPhongController::class, 'show'])->where('datBaoPhong', 'BP-[A-Z0-9]{14}')->name('show');
    Route::post('/{datBaoPhong}/chap-nhan', [DatBaoPhongController::class, 'chapNhan'])->name('chapnhan');
    Route::post('/{datBaoPhong}/thanh-toan', [BaoPhongPaymentController::class, 'batDau'])->middleware('throttle:10,1')->name('payment.start');
});

// phim
Route::get('/phim', [PhimController::class, 'danhSach'])->name('phim.danh_sach');
Route::get('/phim/{phim}', [PhimController::class, 'chiTiet'])->name('phim.chi_tiet');

Route::get('/lich-chieu', function () {
    $homNay = Carbon::today();
    $suatChieuCongKhai = SuatChieu::whereHas('phim', fn ($query) => $query->trongDanhMuc());
    $suatDauTien = (clone $suatChieuCongKhai)->whereDate('ngay_chieu', '>=', $homNay)
        ->orderBy('ngay_chieu')
        ->first();
    $ngayDangChon = request('ngay')
        ? Carbon::parse(request('ngay'))
        : Carbon::parse($suatDauTien?->ngay_chieu ?? $homNay);

    $tatCaChiNhanhs = ChiNhanh::with('khuVuc')->withCount(['phongChieus as so_suat_chieu' => function ($query) use ($ngayDangChon) {
        $query->whereHas('suatChieus', fn ($q) => $q->whereDate('ngay_chieu', $ngayDangChon)
            ->whereHas('phim', fn ($phim) => $phim->trongDanhMuc()));
    }])->orderBy('ten_chi_nhanh')->get();

    $chiNhanhIdCoSuat = (clone $suatChieuCongKhai)->with('phongChieu')
        ->whereDate('ngay_chieu', $ngayDangChon)
        ->orderBy('gio_bat_dau')
        ->get()
        ->first()?->phongChieu?->chi_nhanh_id;
    $chiNhanhTheoRequest = $tatCaChiNhanhs->firstWhere('id', (int) request('chi_nhanh_id'));
    $chiNhanhCoSuat = $tatCaChiNhanhs->firstWhere('id', $chiNhanhIdCoSuat);
    $danhSachKhuVuc = KhuVuc::where('trang_thai', true)->orderBy('ten_khu_vuc')->get();
    $khuVucDangChon = $danhSachKhuVuc->firstWhere('slug', request('khu_vuc'))
        ?? $chiNhanhTheoRequest?->khuVuc
        ?? $chiNhanhCoSuat?->khuVuc
        ?? $danhSachKhuVuc->first();
    $chiNhanhs = $tatCaChiNhanhs
        ->filter(fn ($chiNhanh) => (int) $chiNhanh->khu_vuc_id === (int) $khuVucDangChon?->id)
        ->values();
    $chiNhanhDangChon = $chiNhanhs->firstWhere('id', (int) request('chi_nhanh_id'))
        ?? $chiNhanhs->firstWhere('id', $chiNhanhIdCoSuat)
        ?? $chiNhanhs->first();

    $lichChieus = collect();
    if ($chiNhanhDangChon) {
        $lichChieus = (clone $suatChieuCongKhai)->with('phim.tags', 'phongChieu.chiNhanh.khuVuc')
            ->whereDate('ngay_chieu', $ngayDangChon)
            ->whereHas('phongChieu', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhDangChon->id))
            ->orderBy('gio_bat_dau')
            ->get()
            ->groupBy('phim_id');
    }

    $ngayChieus = collect(range(0, 6))->map(fn ($i) => $homNay->copy()->addDays($i));
    $quanDaNangs = $danhSachKhuVuc->map(function ($khuVuc) use ($tatCaChiNhanhs) {
        return [
            'ten' => $khuVuc->ten_khu_vuc,
            'slug' => $khuVuc->slug,
            'so_luong' => $tatCaChiNhanhs->where('khu_vuc_id', $khuVuc->id)->count(),
        ];
    });

    return view('lich_chieu.danh_sach', compact(
        'chiNhanhs',
        'chiNhanhDangChon',
        'lichChieus',
        'ngayChieus',
        'ngayDangChon',
        'quanDaNangs',
        'khuVucDangChon'
    ));
})->name('lichchieu.danh_sach');

Route::get('/rap', function () {
    $khuVucs = KhuVuc::where('trang_thai', true)->orderBy('ten_khu_vuc')->get();
    $chiNhanhs = \App\Models\ChiNhanh::with('khuVuc')
        ->when(request('khu_vuc'), function ($query, $slug) {
            $query->whereHas('khuVuc', fn ($q) => $q->where('slug', $slug));
        })
        ->when(request('keyword'), function ($query, $keyword) {
            $query->where(function ($q) use ($keyword) {
                $q->where('ten_chi_nhanh', 'like', '%' . $keyword . '%')
                    ->orWhere('dia_chi', 'like', '%' . $keyword . '%');
            });
        })
        ->orderBy('ten_chi_nhanh')
        ->get();

    return view('rap.danh_sach', compact('chiNhanhs', 'khuVucs'));
})->name('rap.danh_sach');

Route::get('/ho-tro', fn () => view('pages.simple', [
    'tieuDe' => 'Hỗ trợ',
    'noiDung' => 'Bạn có thể xem lịch chiếu, chọn phim và quản lý vé đã đặt. Hotline demo: 1900 0000.',
]))->name('ho_tro');

Route::match(['get', 'post'], '/dat-ve/payment-ipn/{gateway}', [DatVeController::class, 'ipnThanhToan'])->name('datve.payment.ipn');

//dat ve
Route::get('/dat-ve/thanh-cong', [DatVeController::class, 'thanhCong'])->name('datve.thanhcong');
Route::get('/dat-ve/thanh-toan', [DatVeController::class, 'thanhToan'])->name('datve.thanhtoan');
Route::post('/dat-ve/thanh-toan/xac-nhan', [DatVeController::class, 'xacNhanThanhToan'])->name('datve.thanhtoan.xacnhan');
Route::get('/dat-ve/payment-test/{donThanhToan}', [DatVeController::class, 'congThanhToanTest'])->name('datve.payment.test');
Route::post('/dat-ve/payment-test/{donThanhToan}/hoan-tat', [DatVeController::class, 'hoanTatThanhToan'])->name('datve.payment.test.hoantat');
Route::get('/dat-ve/payment-return/{gateway}', [DatVeController::class, 'ketQuaThanhToan'])->name('datve.payment.return');
Route::get('/dat-ve/{suatChieu}', [DatVeController::class, 'chonGhe'])
    ->name('datve.chonghe')
    ->missing(fn () => redirect()
        ->route('lichchieu.danh_sach')
        ->withErrors(['loi' => 'Suất chiếu không tồn tại hoặc đã bị xóa. Vui lòng chọn suất chiếu khác.']));
Route::post('/dat-ve/{suatChieu}/xac-nhan', [DatVeController::class, 'xacNhan'])
    ->name('datve.xacnhan')
    ->missing(fn () => redirect()
        ->route('lichchieu.danh_sach')
        ->withErrors(['loi' => 'Suất chiếu không tồn tại hoặc đã bị xóa. Vui lòng chọn suất chiếu khác.']));

Route::middleware('auth')->group(function () {
    Route::get('/ve-cua-toi', [DatVeController::class, 'danhSachVe'])->name('datve.danhsachve');
    Route::get('/ve-cua-toi/{ve}', [DatVeController::class, 'chiTietVe'])->name('datve.chitietve');
    Route::delete('/ve-cua-toi/{ve}/huy', [DatVeController::class, 'huyVe'])->name('datve.huyve');
    Route::post('/ve-cua-toi/{ve}/giu-ve', [DatVeController::class, 'giuVe'])->name('datve.giuve');
    Route::post('/ve-cua-toi/{ve}/xac-nhan-huy', [DatVeController::class, 'xacNhanHuy'])->name('datve.xacnhanhuy');
    Route::get('/ve-cua-toi/{ve}/trang-thai-huy', [DatVeController::class, 'trangThaiHuy'])->name('datve.trangthaihuy');
    Route::get('/lich-su-giao-dich', [ProfileController::class, 'lichSuGiaoDich'])->name('profile.lichsugiaodich');
    Route::post('/thong-bao/danh-dau-da-doc', function () {
        auth()->user()->unreadNotifications->markAsRead();

        return back();
    })->name('thongbao.dadoc');
    Route::get('/phim-xem-sau', [XemSauController::class, 'index'])->name('phim.xemsau.danhsach');
    Route::post('/phim/{phim}/danh-gia', [DanhGiaController::class, 'luu'])->name('danhgia.luu');
    Route::delete('/danh-gia/{danhGia}', [DanhGiaController::class, 'xoa'])->name('danhgia.xoa');
    Route::post('/phim/{phim}/xem-sau', [XemSauController::class, 'toggle'])->name('phim.xemsau');
});
