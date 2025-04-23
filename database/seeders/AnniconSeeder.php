<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnniconSeeder extends Seeder
{
    public function run()
    {
        $announcementIds = range(110, 1034);
        $iconIds = [1, 2, 4];
        $data = [];

        foreach ($announcementIds as $announcementId) {
            // 30% вероятность что у объявления не будет иконок
            if (rand(1, 100) <= 30) {
                continue;
            }

            // Определяем сколько иконок будет у этого объявления
            $iconsCount = rand(1, 3);
            shuffle($iconIds);

            for ($i = 0; $i < $iconsCount; $i++) {
                $data[] = [
                    'announcement_id' => $announcementId,
                    'icon_id' => $iconIds[$i],
                ];

                // Ограничиваем размер пакета для вставки
                if (count($data) >= 500) {
                    DB::table('announcement_icons')->insert($data);
                    $data = [];
                }
            }
        }

        // Вставить оставшиеся записи
        if (!empty($data)) {
            DB::table('announcement_icons')->insert($data);
        }
    }
}
