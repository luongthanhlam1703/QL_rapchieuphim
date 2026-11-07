<?php

namespace Database\Seeders;

use App\Models\Phim;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MovieTagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            'the_loai' => ['Hành động', 'Kinh dị', 'Gia đình', 'Hài', 'Tình cảm', 'Tâm lý'],
            'ngon_ngu' => ['Tiếng Anh', 'Tiếng Việt', 'Tiếng Trung', 'Tiếng Hàn'],
        ];

        $tagIds = [];
        foreach ($tags as $loai => $tenTags) {
            foreach ($tenTags as $tenTag) {
                $tag = Tag::updateOrCreate(
                    ['slug' => Str::slug($tenTag)],
                    ['ten_tag' => $tenTag, 'loai' => $loai]
                );
                $tagIds[$tenTag] = $tag->id;
            }
        }

        Phim::with('tags')->get()->each(function (Phim $phim) use ($tagIds) {
            $ids = [];
            foreach ($tagIds as $tenTag => $id) {
                if (str_contains($phim->the_loai ?? '', $tenTag)) {
                    $ids[] = $id;
                }
            }

            if (($phim->quoc_gia ?? '') === 'Việt Nam') {
                $ids[] = $tagIds['Tiếng Việt'];
            } elseif (($phim->quoc_gia ?? '') === 'Mỹ') {
                $ids[] = $tagIds['Tiếng Anh'];
            }

            if (! $ids) {
                $ids[] = $tagIds['Tiếng Việt'];
            }

            $phim->tags()->syncWithoutDetaching(array_unique($ids));
        });
    }
}
