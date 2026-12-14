<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'expense_category_id',
        'product_id',
        'tanggal',
        'qty',
        'harga_satuan',
        'total_pengeluaran',
        'catatan',
        'bukti_foto',
        'input_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'qty' => 'integer',
        'harga_satuan' => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function product()
    {
        return $this->belongsTo(Barang::class, 'product_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'input_by');
    }

}
