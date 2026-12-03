<?php

namespace App\Services;

use App\Models\NhatKyThaoTac;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NhatKyThaoTacService
{
    public function ghi(string $hanhDong, int $chiNhanhId, string $tomTat, array $options = []): NhatKyThaoTac
    {
        $doiTuong = $options['doi_tuong'] ?? null;

        return NhatKyThaoTac::create([
            'chi_nhanh_id' => $chiNhanhId,
            'nguoi_thuc_hien_id' => auth('staff')->id(),
            'hanh_dong' => $hanhDong,
            'doi_tuong_loai' => $doiTuong instanceof Model ? $doiTuong->getTable() : strtok($hanhDong, '.'),
            'doi_tuong_id' => $doiTuong instanceof Model ? $doiTuong->getKey() : null,
            'nhan_vien_lien_quan_id' => $options['nhan_vien_lien_quan_id'] ?? null,
            'tom_tat' => Str::limit($tomTat, 500, ''),
            'truoc' => isset($options['truoc']) ? $this->locDuLieu($options['truoc']) : null,
            'sau' => isset($options['sau']) ? $this->locDuLieu($options['sau']) : null,
        ]);
    }

    private function locDuLieu(array $data): array
    {
        $safe = [];
        foreach ($data as $key => $value) {
            if (preg_match('/password|mat_?khau|token|secret|api_?key|authorization|cookie/i', (string) $key)) {
                continue;
            }
            $safe[$key] = is_array($value) ? $this->locDuLieu($value) : $value;
        }

        return $safe;
    }
}
