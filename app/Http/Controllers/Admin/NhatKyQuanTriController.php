<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NhatKyQuanTri;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NhatKyQuanTriController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['doi_tuong' => ['nullable', Rule::in(array_keys(NhatKyQuanTri::DOI_TUONG))]]);
        $doiTuong = $data['doi_tuong'] ?? null;
        $nhatKy = NhatKyQuanTri::when($doiTuong, fn ($q) => $q->where('doi_tuong', $doiTuong))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.nhat_ky.index', compact('nhatKy', 'doiTuong'));
    }
}
