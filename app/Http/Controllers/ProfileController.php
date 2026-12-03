<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ThanhToanOnline;
use App\Models\Ve;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $request->user()->dongBoChiTieuTuVe();

        return view('profile.edit', [
            'user' => $request->user()->refresh(),
            'bankLink' => $request->user()->bankLink()->first(),
        ]);
    }

    public function lichSuGiaoDich(Request $request): View
    {
        $request->validate([
            'trang_thai' => 'nullable|in:da_thanh_toan,cho_thanh_toan,that_bai,da_huy',
            'keyword' => 'nullable|string|max:150',
        ]);
        app(\App\Services\HuyVeService::class)->chotHuyHetHan($request->user()->id);
        app(\App\Services\GiuGheService::class)->huyVeQuaHan($request->user()->id);
        $request->user()->dongBoChiTieuTuVe();

        $tatCaVe = Ve::with('suatChieu.phim', 'ghe')->where('user_id', $request->user()->id)->latest()->get();
        $thongTinVe = static function ($ves): array {
            return [
                'ten_phim' => $ves->map(fn ($ve) => $ve->bill_ten_phim ?: $ve->suatChieu?->phim?->ten_phim)->filter()->unique()->join(', '),
                'ghe_ngoi' => $ves->map(fn ($ve) => $ve->ghe?->ky_hieu_ghe ?: $ve->bill_ghe_ngoi)->filter()->unique()->join(', '),
                'chi_tiet_url' => $ves->isNotEmpty() ? url('/ve-cua-toi/' . $ves->first()->id) : null,
            ];
        };
        $cacDonThanhToan = ThanhToanOnline::where('user_id', $request->user()->id)
            ->latest()
            ->orderByDesc('id')
            ->get();
        $veIdsDaCoGiaoDich = $cacDonThanhToan->flatMap(fn ($don) => $don->ve_ids ?? [])->unique()->all();
        $donThanhToanList = $cacDonThanhToan->toBase()
            ->map(function (ThanhToanOnline $donThanhToan) use ($tatCaVe, $thongTinVe) {
                return (object) [
                    'ma_don' => $donThanhToan->ma_don ?: 'GD' . str_pad($donThanhToan->id, 6, '0', STR_PAD_LEFT),
                    'so_ve' => count($donThanhToan->ve_ids ?? []),
                    'ngay_giao_dich' => $donThanhToan->thanh_toan_luc ?: $donThanhToan->updated_at,
                    'cong_thanh_toan' => $donThanhToan->cong_thanh_toan,
                    'trang_thai' => $donThanhToan->trang_thai,
                    'tong_tien' => (int) $donThanhToan->tong_tien,
                    ...$thongTinVe($tatCaVe->whereIn('id', $donThanhToan->ve_ids ?? [])),
                ];
            });

        $maDonDaCo = $donThanhToanList->pluck('ma_don')->filter()->all();

        $giaoDichTuVe = $tatCaVe->whereNotIn('id', $veIdsDaCoGiaoDich)
            ->groupBy(fn (Ve $ve) => $ve->ma_dat_ve ?: $ve->ma_ve ?: 'VE' . $ve->id)
            ->reject(fn ($veTheoDon, $maDon) => in_array($maDon, $maDonDaCo, true))
            ->map(function ($veTheoDon, string $maDon) use ($thongTinVe) {
                $veDauTien = $veTheoDon->sortByDesc('created_at')->first();
                $trangThai = $veTheoDon->contains(fn (Ve $ve) => $ve->trang_thai === 'da_thanh_toan')
                    ? 'da_thanh_toan'
                    : ($veTheoDon->contains(fn (Ve $ve) => $ve->trang_thai === 'cho_thanh_toan') ? 'cho_thanh_toan' : 'da_huy');

                return (object) [
                    'ma_don' => $maDon,
                    'so_ve' => $veTheoDon->count(),
                    'ngay_giao_dich' => $veDauTien?->bill_ngay_giao_dich ?: $veDauTien?->updated_at,
                    'cong_thanh_toan' => $veDauTien?->bill_phuong_thuc,
                    'trang_thai' => $trangThai,
                    'tong_tien' => (int) $veTheoDon->sum('tong_tien'),
                    ...$thongTinVe($veTheoDon),
                ];
            })
            ->values();

        $tatCaGiaoDich = $donThanhToanList
            ->merge($giaoDichTuVe)
            ->sortByDesc(fn ($giaoDich) => $giaoDich->ngay_giao_dich ? strtotime((string) $giaoDich->ngay_giao_dich) : 0)
            ->values();

        $thongKeGiaoDich = [
            'tong' => $tatCaGiaoDich->count(),
            'thanh_cong' => $tatCaGiaoDich->whereIn('trang_thai', ['da_thanh_toan', 'thanh_cong'])->count(),
            'khong_thanh_cong' => $tatCaGiaoDich->whereIn('trang_thai', ['that_bai', 'qua_han', 'da_huy'])->count(),
        ];
        $trangThai = $request->query('trang_thai');
        $keyword = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim((string) $request->query('keyword', ''))));
        $ketQua = $tatCaGiaoDich->filter(function ($giaoDich) use ($trangThai, $keyword) {
            $dungTrangThai = match ($trangThai) {
                'da_thanh_toan' => in_array($giaoDich->trang_thai, ['da_thanh_toan', 'thanh_cong'], true),
                'that_bai' => in_array($giaoDich->trang_thai, ['that_bai', 'qua_han'], true),
                null, '' => true,
                default => $giaoDich->trang_thai === $trangThai,
            };
            $noiDung = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($giaoDich->ma_don . ' ' . $giaoDich->ten_phim));
            return $dungTrangThai && ($keyword === '' || str_contains($noiDung, $keyword));
        })->values();

        $perPage = 5;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $giaoDichList = new LengthAwarePaginator(
            $ketQua->forPage($currentPage, $perPage)->values(),
            $ketQua->count(),
            $perPage,
            $currentPage,
            ['path' => route('profile.lichsugiaodich')]
        );
        $giaoDichList->withQueryString();

        return view('profile.lich_su_giao_dich', [
            'giaoDichList' => $giaoDichList,
            'thongKeGiaoDich' => $thongKeGiaoDich,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $duLieu = $request->validated();
        unset($duLieu['avatar']);

        $request->user()->fill($duLieu);

        if ($request->hasFile('avatar')) {
            if ($request->user()->avatar_path) {
                Storage::disk('public')->delete($request->user()->avatar_path);
            }

            $request->user()->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
