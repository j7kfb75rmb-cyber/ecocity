<?php

namespace Database\Seeders;

use App\Models\ActivityDirection;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'parks' => 'Уборка парков и скверов',
            'water' => 'Очистка берегов водоёмов',
            'streets' => 'Уборка городских улиц',
            'greening' => 'Озеленение территорий',
        ] as $slug => $name) {
            ActivityDirection::create(['name' => $name, 'slug' => $slug]);
        }
    }
}