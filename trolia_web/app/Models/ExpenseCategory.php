<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    public const FIXED_NAMES = [
        'Isi Ulang GAS',
        'Isi Ulang Galon',
        'Operasional',
    ];

    protected $fillable = ['nama'];

    public static function fixedCategories()
    {
        $categories = self::whereIn('nama', self::FIXED_NAMES)->get()->keyBy('nama');

        return collect(self::FIXED_NAMES)
            ->map(fn (string $name) => $categories->get($name))
            ->filter()
            ->values();
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'expense_category_id');
    }
}
