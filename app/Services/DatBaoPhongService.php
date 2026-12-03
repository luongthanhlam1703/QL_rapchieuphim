<?php

namespace App\Services;

use App\Models\DatBaoPhong;
use App\Models\PhongChieu;
use App\Models\ThanhToanBaoPhong;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DatBaoPhongService
{
    public function baoCao(int $chiNhanhId, string $tuNgay, string $denNgay): array
    {
        $batDau = Carbon::parse($tuNgay)->startOfDay();
        $ketThuc = Carbon::parse($denNgay)->startOfDay()->addDay();
        $trongKy = fn ($query, string $cot) => $query->where($cot, '>=', $batDau)->where($cot, '<', $ketThuc);
        $dons = DatBaoPhong::where('chi_nhanh_id', $chiNhanhId);
        $daThu = $trongKy(ThanhToanBaoPhong::whereHas('datBaoPhong', fn ($q) => $q->where('chi_nhanh_id', $chiNhanhId)), 'da_thu_luc')
            ->selectRaw('loai, SUM(so_tien) AS tong')->groupBy('loai')->pluck('tong', 'loai');
        $daHoan = (int) $trongKy((clone $dons)->where('trang_thai', 'da_huy'), 'huy_luc')->sum('da_hoan');
        $doiSoat = DB::table('doi_soat_bao_phong')->join('thanh_toan_bao_phong', 'thanh_toan_bao_phong.id', '=', 'doi_soat_bao_phong.thanh_toan_bao_phong_id')
            ->join('dat_bao_phong', 'dat_bao_phong.id', '=', 'thanh_toan_bao_phong.dat_bao_phong_id')
            ->where('dat_bao_phong.chi_nhanh_id', $chiNhanhId);
        $hoanQuaDoiSoat = $trongKy((clone $doiSoat)->where('doi_soat_bao_phong.ket_qua', 'da_hoan'), 'doi_soat_bao_phong.created_at')->sum('thanh_toan_bao_phong.so_tien');
        $hoanPhatSinh = $trongKy($doiSoat, 'doi_soat_bao_phong.da_hoan_phat_sinh_luc')->sum('thanh_toan_bao_phong.so_tien');
        $conPhaiThu = $trongKy((clone $dons)->where('trang_thai', 'da_xac_nhan')
            ->whereColumn('da_thu', '<', 'tong_tien'), 'bat_dau');

        return [
            'coc' => (int) $daThu->get('coc'),
            'con_lai' => (int) $daThu->get('con_lai'),
            'toan_bo' => (int) $daThu->get('toan_bo'),
            'da_hoan' => $daHoan,
            'hoan_qua_doi_soat' => (int) $hoanQuaDoiSoat + (int) $hoanPhatSinh,
            'thuc_thu' => (int) $daThu->sum() - $daHoan,
            'so_don_con_phai_thu' => (clone $conPhaiThu)->count(),
            'con_phai_thu' => (int) $conPhaiThu->sum(DB::raw('tong_tien - da_thu')),
        ];
    }

    public function baoGia(DatBaoPhong $don, array $data): void
    {
        DB::transaction(function () use ($don, $data) {
            $phong = PhongChieu::with('chiNhanh')->lockForUpdate()->findOrFail($data['phong_chieu_id']);
            $don = DatBaoPhong::whereKey($don->id)->lockForUpdate()->firstOrFail();
            $batDau = Carbon::parse($data['bat_dau']);
            $ketThuc = Carbon::parse($data['ket_thuc']);
            $han = Carbon::parse($data['han_thanh_toan']);

            $this->kiemTra($don->trang_thai === 'cho_duyet', 'Yêu cầu này đã được xử lý.');
            $this->kiemTra($phong->chi_nhanh_id === $don->chi_nhanh_id && $phong->trang_thai === 'hoat_dong'
                && $phong->chiNhanh->trang_thai === 'hoat_dong' && $phong->suc_chua >= $don->so_khach,
                'Chọn phòng đang hoạt động, đúng chi nhánh và đủ sức chứa.');
            $this->kiemTra($han->isFuture() && $han->lt($batDau), 'Hạn giữ phòng phải sau hiện tại và trước giờ chiếu.');

            $lich = app(SuatChieuKhaDungService::class);
            $suatTrung = $lich->suatChieuBiTrung($phong->id, $batDau->toDateString(), $batDau->format('H:i'), $ketThuc->format('H:i'));
            $this->kiemTra(! $suatTrung && ! $this->trungPhong($phong->id, $batDau, $ketThuc), 'Phòng đã có lịch trùng khung giờ hoặc thời gian dọn phòng.');

            $tong = (int) $data['tong_tien'];
            $coc = (int) ($data['tien_coc'] ?? 0);
            if ($don->cach_tra === 'coc') {
                $this->kiemTra($coc > 0 && $coc < $tong, 'Tiền cọc phải lớn hơn 0 và nhỏ hơn tổng tiền.');
            }
            $don->update([
                'phong_chieu_id' => $phong->id, 'bat_dau' => $batDau, 'ket_thuc' => $ketThuc,
                'han_thanh_toan' => $han, 'tong_tien' => $tong, 'phan_hoi' => $data['phan_hoi'] ?? null,
                'trang_thai' => 'cho_thanh_toan',
            ]);
            $don->thanhToans()->create([
                'loai' => $don->cach_tra === 'coc' ? 'coc' : 'toan_bo',
                'so_tien' => $don->cach_tra === 'coc' ? $coc : $tong,
            ]);
            $this->emailKhachVangLai($don, 'Báo giá đặt bao phòng', 'Rạp đã gửi báo giá. Vui lòng mở đơn để xem và xác nhận trước hạn giữ phòng.');
        }, 3);
    }

    public function trungPhong(int $phongId, Carbon $batDau, Carbon $ketThuc): bool
    {
        return DatBaoPhong::giuPhong()->where('phong_chieu_id', $phongId)
            ->where('bat_dau', '<', $ketThuc->copy()->addMinutes(15))
            ->where('ket_thuc', '>', $batDau->copy()->subMinutes(15))->exists();
    }

    public function duocThu(DatBaoPhong $don): bool
    {
        return $don->chap_nhan_luc && $don->bat_dau?->isFuture()
            && ($don->trang_thai === 'da_xac_nhan'
                || ($don->trang_thai === 'cho_thanh_toan' && $don->han_thanh_toan->isFuture()));
    }

    public function ghiNhanThu(DatBaoPhong $don, ThanhToanBaoPhong $lenh, string $phuongThuc, ?string $ma, ?int $nhanVienId = null): void
    {
        $lenh->update([
            'phuong_thuc' => $phuongThuc, 'ma_giao_dich' => $ma, 'da_thu_luc' => now(), 'thu_boi' => $nhanVienId,
        ]);
        $daThu = $don->da_thu + $lenh->so_tien;
        $don->update([
            'da_thu' => $daThu, 'trang_thai' => 'da_xac_nhan',
            'ma_vao_rap' => $daThu === $don->tong_tien ? 'BPV-'.Str::upper(Str::random(32)) : null,
        ]);
        if ($lenh->loai === 'coc') {
            $don->thanhToans()->create(['loai' => 'con_lai', 'so_tien' => $don->tong_tien - $daThu]);
        }
        $this->emailKhachVangLai($don, 'Biên lai đặt bao phòng', 'Biên lai '.$don->ma_don.'-'.$lenh->id
            .' — '.$lenh->tenKhoanThu().' '.number_format($lenh->so_tien, 0, ',', '.').' đ.'
            .' Số tiền còn lại '.number_format($don->tong_tien - $daThu, 0, ',', '.').' đ.');
    }

    public function emailKhachVangLai(DatBaoPhong $don, string $tieuDe, string $noiDung): void
    {
        if ($don->user_id) {
            return;
        }

        DB::afterCommit(function () use ($don, $tieuDe, $noiDung) {
            try {
                Mail::raw($noiDung."\n\nMở đơn bao phòng: ".$don->urlKhach(),
                    fn ($message) => $message->to($don->email)->subject($tieuDe.' '.$don->ma_don));
            } catch (Throwable $error) {
                report($error);
            }
        });
    }

    public function kiemTra(bool $hopLe, string $thongBao): void
    {
        if (! $hopLe) {
            throw ValidationException::withMessages(['bao_phong' => $thongBao]);
        }
    }
}
