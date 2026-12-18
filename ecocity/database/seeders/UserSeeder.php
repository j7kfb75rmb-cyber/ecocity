<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->make('Администратор EcoCity', 'admin@ecocity.wsk', '+77011000001', 'adminpass', UserRole::Admin);
        $this->make('Второй администратор', 'admin2@ecocity.wsk', '+77011000002', 'adminpass2', UserRole::Admin);

        $names = [
            'Айдар Нурланов', 'Дана Сейтказина', 'Ерлан Жумабаев', 'Мадина Оразова', 'Тимур Касымов',
            'Алия Бекова', 'Руслан Ахметов', 'Сабина Искакова', 'Данияр Серикбаев', 'Камила Темирова',
            'Арман Оспанов', 'Гульнара Мусина', 'Нурсултан Алиев', 'Асель Кенжебаева', 'Бауыржан Сатыбалдин',
            'Ирина Волкова', 'Максим Орлов', 'Динара Рахимова', 'Олжас Токаев', 'Жанна Абдрахманова',
            'Антон Белов', 'Зарина Ким', 'Санжар Маратов', 'Ольга Лебедева', 'Ренат Хасенов',
            'Айгерим Нургалиева', 'Виктор Попов', 'Малика Юсупова', 'Азамат Тлеуов', 'Заблокированный Пользователь',
        ];

        foreach ($names as $i => $name) {
            $n = $i + 1;
            $this->make(
                $name,
                sprintf('user%02d@ecocity.wsk', $n),
                '+7701'.sprintf('%07d', $n),
                'userpass1',
                UserRole::User,
                $n === 30 ? 'Нарушение правил сообщества' : null,
            );
        }
    }

    private function make(string $name, string $email, string $phone, string $password, UserRole $role, ?string $blockedReason = null): void
    {
        $user = new User(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password]);
        $user->forceFill([
            'role' => $role,
            'is_blocked' => $blockedReason !== null,
            'blocked_reason' => $blockedReason,
            'blocked_at' => $blockedReason ? now() : null,
        ])->save();
    }
}