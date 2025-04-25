<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class AnnouncementsSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create('ru_RU');

        // Массив с разными форматами адресов
        $addressFormats = [
            'г. {{city}}, ул. {{street}}, д. {{building}}, кв. {{apartment}}',
            '{{city}}, {{street}} ул., д. {{building}}',
            '{{city}}, район {{district}}, ул. {{street}}, д. {{building}}, кв. {{apartment}}',
            '{{city}}, микрорайон {{microdistrict}}, д. {{building}}',
            '{{region}} обл., {{city}}, ул. {{street}}, д. {{building}}',
            '{{region}} обл., {{district}} р-н, {{village}}, ул. {{street}}, д. {{building}}',
            '{{region}} край, {{city}}, пр-т {{street}}, д. {{building}}, кв. {{apartment}}',
            '{{region}} обл., {{village}}, ул. {{street}}, д. {{building}}',
            '{{city}}, {{street}} ул., {{building}}',
            '{{city}}, {{street}}, {{building}}',
        ];

        // Получаем все объявления
        $announcements = DB::table('announcements')->get();

        foreach ($announcements as $announcement) {
            // Выбираем случайный формат адреса
            $format = $addressFormats[array_rand($addressFormats)];

            // Генерируем адрес
            $address = $this->generateAddress($faker, $format);

            // Обновляем запись
            DB::table('announcements')
                ->where('id', $announcement->id)
                ->update(['address' => $address]);
        }
    }

    protected function generateAddress($faker, $format)
    {
        $placeholders = [
            '{{city}}' => $faker->city,
            '{{street}}' => $faker->streetName,
            '{{building}}' => $faker->buildingNumber,
            '{{apartment}}' => $faker->numberBetween(1, 200),
            '{{district}}' => $faker->randomElement(['Центральный', 'Северный', 'Южный', 'Западный', 'Восточный']),
            '{{microdistrict}}' => $faker->randomElement(['Солнечный', 'Зеленый', 'Центральный', 'Молодежный', 'Речной']),
            '{{region}}' => $faker->region,
            '{{village}}' => $faker->randomElement([
                'село '.$faker->word,
                'деревня '.$faker->word,
                'поселок '.$faker->word,
                'станица '.$faker->word,
                'хутор '.$faker->word,
            ]),
        ];

        $address = $format;
        foreach ($placeholders as $placeholder => $value) {
            $address = str_replace($placeholder, $value, $address);
        }

        return $address;
    }
}
