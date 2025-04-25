<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AnnouncementImagesSeeder extends Seeder
{
    private $sourceDir = 'C:\Users\matem\Downloads\images';

    public function run()
    {
        $files = scandir($this->sourceDir);
        $imageFiles = array_values(array_filter($files, fn($file) => preg_match('/\.(jpg|jpeg|png|gif)$/i', $file)));

        if (empty($imageFiles)) {
            echo "Нет изображений в исходной директории\n";
            return;
        }

        $imagesToInsert = [];

        foreach (range(110, 1109) as $adsId) {
            // Определяем тип объявления (2-6)
            $typeCode = $this->getTypeIdByAdsId($adsId);

            // Create directory if it doesn't exist
            $destinationDir = storage_path("announcements/{$typeCode}");
            if (!File::exists($destinationDir)) {
                File::makeDirectory($destinationDir, 0755, true);
            }

            $imageCount = rand(1, 5);

            for ($i = 0; $i < $imageCount; $i++) {
                $randomImage = $imageFiles[array_rand($imageFiles)];
                $extension = pathinfo($randomImage, PATHINFO_EXTENSION);

                // Генерация уникального имени файла
                $filename = sprintf("%s_%d_%s.%s",
                    $typeCode,
                    $adsId,
                    Str::random(5),
                    $extension
                );

                // Copy the file
                copy("{$this->sourceDir}/{$randomImage}", "{$destinationDir}/{$filename}");

                $imagesToInsert[] = [
                    'ads_id' => $adsId,
                    'path' => "/storage/announcements/{$typeCode}/{$filename}",
                    'code' => "IMG_{$adsId}_{$i}_" . Str::random(3),
                ];
            }
        }

        foreach (array_chunk($imagesToInsert, 100) as $chunk) {
            DB::table('images')->insert($chunk);
        }
    }

    private function getTypeIdByAdsId($adsId)
    {
        $ann = DB::table("announcements")->where("id", $adsId)->first();
        $typeCodes = [
            2 => 'lost',
            3 => 'found',
            4 => 'giveaway',
            5 => 'want',
            6 => 'other'
        ];
        return $typeCodes[$ann->type_id] ?? 'other';
    }
}
