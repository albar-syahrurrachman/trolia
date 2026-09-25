<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (ExpenseCategory::FIXED_NAMES as $nama) {
            ExpenseCategory::firstOrCreate(['nama' => $nama]);
        }
    }
}
