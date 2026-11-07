<?php

namespace Database\Seeders;

use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CurrentWeekShowtimeSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $lastDay = $now->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $films = Phim::whereIn('trang_thai', ['dang_chieu', 'sap_chieu'])
            ->whereDate('ngay_khoi_chieu', '<=', $lastDay->toDateString())
            ->where('thoi_luong', '>', 0)->orderBy('id')->get();
        $rooms = PhongChieu::where('trang_thai', 'hoat_dong')
            ->whereHas('chiNhanh', fn ($query) => $query->where('trang_thai', 'hoat_dong')
                ->whereIn('ten_chi_nhanh', array_column(DaNangCinemaSeeder::CINEMAS, 0)))
            ->has('ghes')->orderBy('chi_nhanh_id')->orderBy('id')->get();

        if ($films->isEmpty() || $rooms->isEmpty()) {
            throw new \RuntimeException('No eligible films or active rooms with seats.');
        }

        $counts = DB::transaction(function () use ($now, $lastDay, $films, $rooms) {
            $counts = [];
            foreach ($rooms as $roomIndex => $room) {
                // Include adjacent dates so overnight screenings also block a slot.
                $existing = SuatChieu::where('phong_chieu_id', $room->id)
                    ->whereBetween('ngay_chieu', [
                        $now->copy()->subDay()->toDateString(),
                        $lastDay->copy()->addDay()->toDateString(),
                    ])->get();

                for ($day = $now->copy()->startOfDay(), $dayIndex = 0;
                    $day->lte($lastDay); $day->addDay(), $dayIndex++) {
                    $date = $day->toDateString();
                    $counts[$date] ??= 0;
                    foreach (['09:00', '12:00', '15:00', '18:00', '21:00'] as $slotIndex => $time) {
                        $start = Carbon::parse("$date $time", $now->timezone);
                        // Keep new screenings outside the 30-minute online booking cutoff.
                        if ($start->lte($now->copy()->addMinutes(30))) {
                            continue;
                        }
                        $eligibleFilms = $films->filter(fn ($film) => $film->ngay_khoi_chieu <= $date)->values();
                        if ($eligibleFilms->isEmpty()) {
                            continue;
                        }
                        $film = $eligibleFilms[($roomIndex + $dayIndex + $slotIndex) % $eligibleFilms->count()];
                        $end = $start->copy()->addMinutes((int) $film->thoi_luong);
                        if ($end->toDateString() !== $date) {
                            continue;
                        }
                        $overlap = $existing->contains(function ($show) use ($start, $end, $now) {
                            $oldStart = Carbon::parse($show->ngay_chieu . ' ' . $show->gio_bat_dau, $now->timezone);
                            $oldEnd = Carbon::parse($show->ngay_chieu . ' ' . $show->gio_ket_thuc, $now->timezone);
                            if ($oldEnd->lte($oldStart)) {
                                $oldEnd->addDay();
                            }
                            return $start->lt($oldEnd->addMinutes(15))
                                && $end->copy()->addMinutes(15)->gt($oldStart);
                        });
                        if ($overlap) {
                            continue;
                        }
                        $existing->push(SuatChieu::create([
                            'phim_id' => $film->id,
                            'phong_chieu_id' => $room->id,
                            'ngay_chieu' => $date,
                            'gio_bat_dau' => $start->format('H:i:s'),
                            'gio_ket_thuc' => $end->format('H:i:s'),
                            'gia_ve_goc' => $day->isWeekend() ? 90000 : 80000,
                            'gia_ve_doi' => $day->isWeekend() ? 180000 : 160000,
                            'dinh_dang' => '2D',
                            'ngon_ngu_hien_thi' => 'Phụ đề Việt',
                            'ghi_chu' => 'Lịch mô phỏng cho dự án, không phải lịch chính thức. Tuần '
                                . $now->copy()->startOfWeek(Carbon::MONDAY)->format('d/m/Y')
                                . ' - ' . $lastDay->format('d/m/Y'),
                        ]));
                        $counts[$date]++;
                    }
                }
            }
            return $counts;
        });

        $this->command?->table(['Date', 'New screenings'], collect($counts)
            ->map(fn ($count, $date) => [$date, $count])->values()->all());
        $this->command?->info('Created ' . array_sum($counts) . ' screenings. Existing screenings were preserved.');
    }
}
