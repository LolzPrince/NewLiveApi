<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    public function run()
    {
        // Массив с именами для генерации случайных имен
        $firstNames = ['Александр', 'Алексей', 'Андрей', 'Артем', 'Борис', 'Вадим', 'Василий', 'Виктор',
            'Владимир', 'Денис', 'Дмитрий', 'Евгений', 'Иван', 'Игорь', 'Кирилл', 'Максим',
            'Михаил', 'Николай', 'Олег', 'Павел', 'Роман', 'Сергей', 'Станислав', 'Тимур'];

        $lastNames = ['Иванов', 'Петров', 'Сидоров', 'Смирнов', 'Кузнецов', 'Васильев', 'Попов',
            'Соколов', 'Михайлов', 'Новиков', 'Федоров', 'Морозов', 'Волков', 'Алексеев',
            'Лебедев', 'Семенов', 'Егоров', 'Павлов', 'Козлов', 'Степанов', 'Николаев'];

        // Создаем 40 пользователей
        for ($i = 0; $i < 40; $i++) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $name = $firstName . ' ' . $lastName;
            $email = Str::slug($firstName) . '.' . Str::slug($lastName) . ($i + 1) . '@example.com';
            $phone = '' . rand(900, 999) . rand(1000000, 9999999);

            User::create([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'password' => Hash::make('password'), // Пароль будет password1, password2 и т.д.
                'role_id' => 9,
                'token' => Str::random(27),
                'verification_code' => Str::random(6),
                'verification_code_sent_at' => now(),
                'email_verified' => true,
                'email_verified_at' => now(),
                'verification_attempts' => 0,
                'created_at' => now()->subDays(rand(0, 365)), // Случайная дата в пределах года
                'updated_at' => now(),
            ]);
        }
    }
}
