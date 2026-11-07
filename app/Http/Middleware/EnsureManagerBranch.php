<?php

namespace App\Http\Middleware;

use App\Models\BaoTri;
use App\Models\NhanVien;
use App\Models\PhanCa;
use App\Models\YeuCauCa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureManagerBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $quanLy = $request->user('staff');
        if ($quanLy?->vai_tro !== 'quan_ly') {
            return $next($request);
        }

        $chiNhanhId = (int) $quanLy->chi_nhanh_id;
        abort_if(! $chiNhanhId || ! $quanLy->chiNhanh()->exists(), 403, 'Tài khoản chưa được phân công chi nhánh.');

        // The account assignment is authoritative; a request cannot select another branch.
        if ($request->has('chi_nhanh_id')) {
            $chiNhanhYeuCau = filter_var($request->input('chi_nhanh_id'), FILTER_VALIDATE_INT);
            abort_if($chiNhanhYeuCau !== $chiNhanhId, 403, 'Bạn chỉ được quản lý thông tin của chi nhánh được phân công.');
        }

        foreach ($request->route()->parameters() as $resource) {
            $chiNhanhTaiNguyen = match (true) {
                $resource instanceof NhanVien, $resource instanceof PhanCa, $resource instanceof YeuCauCa => $resource->chi_nhanh_id,
                $resource instanceof BaoTri => $resource->phongChieu?->chi_nhanh_id,
                default => null,
            };
            if ($resource instanceof NhanVien || $resource instanceof PhanCa || $resource instanceof BaoTri || $resource instanceof YeuCauCa) {
                abort_if((int) $chiNhanhTaiNguyen !== $chiNhanhId, 403, 'Bạn không được truy cập dữ liệu của chi nhánh khác.');
            }
        }

        return $next($request);
    }
}
