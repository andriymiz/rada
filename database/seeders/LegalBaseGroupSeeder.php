<?php

namespace Database\Seeders;

use App\Models\LegalBaseGroup;
use Illuminate\Database\Seeder;

class LegalBaseGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LegalBaseGroup::query()->upsert(
            [
                ['id' => 1, 'title' => 'Основні документи', 'order' => 1],
                ['id' => 2, 'title' => 'Закони України', 'order' => 2],
                ['id' => 3, 'title' => 'Кодекси України', 'order' => 3],
                ['id' => 4, 'title' => 'Статут громади', 'order' => 4],
                ['id' => 5, 'title' => 'Рішення міської ради', 'order' => 5],
                ['id' => 6, 'title' => 'Рішення виконавчого комітету', 'order' => 6],
                ['id' => 7, 'title' => 'Розпорядження міського голови', 'order' => 7],
                ['id' => 8, 'title' => 'Інші документи', 'order' => 8],
            ],
            uniqueBy: ['id'],
            update: ['updated_at'],
        );
    }
}
