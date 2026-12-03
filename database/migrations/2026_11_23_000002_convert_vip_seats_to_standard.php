<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('ghe')->where('loai_ghe', 'vip')->update([
                'loai_ghe' => 'thuong',
                'gia_them' => 0,
            ]);

            DB::table('phong_chieu')
                ->select('id', 'so_do_ghe')
                ->where('so_do_ghe', 'like', '%"vip"%')
                ->chunkById(100, function ($phongChieus) {
                    foreach ($phongChieus as $phong) {
                        $soDo = json_decode($phong->so_do_ghe, true, flags: JSON_THROW_ON_ERROR);
                        $daDoi = false;

                        foreach ($soDo as &$hang) {
                            foreach ($hang as &$ghe) {
                                if (($ghe['loai_ghe'] ?? $ghe['type'] ?? null) === 'vip') {
                                    $ghe['loai_ghe'] = 'thuong';
                                    unset($ghe['type']);
                                    $daDoi = true;
                                }
                            }
                            unset($ghe);
                        }
                        unset($hang);

                        if ($daDoi) {
                            DB::table('phong_chieu')->where('id', $phong->id)->update([
                                'so_do_ghe' => json_encode($soDo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            ]);
                        }
                    }
                });
        });
    }

    public function down(): void
    {
        // Standard seats do not retain the previous seat type or surcharge.
    }
};
