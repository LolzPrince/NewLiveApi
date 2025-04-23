<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class CommentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create('ru_RU');

        // ID пользователей (от 30 до 71)
        $possibleUserIds = range(30, 71);
        shuffle($possibleUserIds);

        // Выбираем случайных пользователей (не всех)
        $selectedUserIds = array_slice($possibleUserIds, 0, rand(25, 40)); // 25-40 пользователей из 42

        // Возможные оценки
        $ratings = ['0', '1', '2', '3', '4', '5'];

        // Примеры отзывов на русском
        $sampleComments = [
            "Сервис просто спаситель! Нашли моего кота Барсика через 3 дня!",
            "Благодаря вам вернули нашего пса Рекса, пропавшего две недели назад.",
            "Плохая работа модераторов, мое объявление проверили только через 5 дней.",
            "Отличная платформа, но нужно больше волонтеров в нашем регионе.",
            "Нашли кошку благодаря этому сервису! Огромное спасибо всем кто помогал!",
            "Интерфейс неудобный, трудно разобраться как разместить объявление.",
            "Мобильное приложение глючит, часто вылетает.",
            "Волонтеры сервиса - настоящие герои! Помогли найти собаку за сутки.",
            "Слишком много спама в комментариях, нужно лучше модерировать.",
            "Благодарю за оперативную помощь! Объявление разместили моментально.",
            "Нашли чужую кошку через сервис, вернули хозяевам - приятно помогать!",
            "Техподдержка не отвечает уже неделю на мой запрос.",
            "Отличная идея, но реализация хромает - часто зависает сайт.",
            "Спасибо за ваш труд! Без вас не нашли бы нашего Шарика.",
            "Карта поиска животных - очень полезный инструмент, помог сузить район поисков.",
            "Много неактуальных объявлений, люди не отмечают когда животное найдено.",
            "Быстро нашли хозяев для найденного нами щенка!",
            "Нужна верификация пользователей, много мошенников.",
            "Группы в соцсетях работают активнее чем этот сервис.",
            "Благодаря координации волонтеров через сервис нашли кота в соседнем дворе!"
        ];

        $commentsCount = 0;
        $maxComments = 50;

        foreach ($selectedUserIds as $userId) {
            if ($commentsCount >= $maxComments) break;

            // Сколько отзывов у этого пользователя (1-3)
            $userCommentCount = rand(1, min(3, $maxComments - $commentsCount));

            // Генерируем разные даты для каждого отзыва
            $dates = [];
            for ($i = 0; $i < $userCommentCount; $i++) {
                $dates[] = $faker->dateTimeBetween('-1 year', 'now')->format('Y-m-d');
            }
            sort($dates);

            for ($i = 0; $i < $userCommentCount; $i++) {
                DB::table('comments')->insert([
                    'comment' => $sampleComments[array_rand($sampleComments)],
                    'rate' => $ratings[array_rand($ratings)],
                    'date' => $dates[$i],
                    'user_id' => $userId,
                    'publish'=> rand(0, 1)
                ]);

                $commentsCount++;
                if ($commentsCount >= $maxComments) break 2;
            }
        }
    }
}
