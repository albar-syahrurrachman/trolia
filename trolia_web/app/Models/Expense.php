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

    protected static function booted(): void
    {
        static::created(function (self $expense) {
            $expense->syncStockForCreate();
        });

        static::updated(function (self $expense) {
            $expense->syncStockForUpdate();
        });

        static::deleted(function (self $expense) {
            $expense->syncStockForDelete();
        });
    }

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

    protected function syncStockForCreate(): void
    {
        if (! $this->product_id || ! $this->qty) {
            return;
        }

        $stok = StokBarang::firstOrCreate(
            ['barang_id' => $this->product_id],
            ['jumlah' => 0, 'keterangan' => 'Stok otomatis dari pembelian']
        );

        $stok->increment('jumlah', (int) $this->qty);
    }

    protected function syncStockForUpdate(): void
    {
        if (! $this->product_id) {
            return;
        }

        $oldQty = (int) ($this->getOriginal('qty') ?? 0);
        $newQty = (int) ($this->qty ?? 0);
        $delta = $newQty - $oldQty;

        if ($delta === 0) {
            return;
        }

        $stok = StokBarang::firstOrCreate(
            ['barang_id' => $this->product_id],
            ['jumlah' => 0, 'keterangan' => 'Stok otomatis dari pembelian']
        );

        if ($delta > 0) {
            $stok->increment('jumlah', $delta);
            return;
        }

        $stok->decrement('jumlah', abs($delta));
    }

    protected function syncStockForDelete(): void
    {
        if (! $this->product_id || ! $this->qty) {
            return;
        }

        $stok = StokBarang::firstOrCreate(
            ['barang_id' => $this->product_id],
            ['jumlah' => 0, 'keterangan' => 'Stok otomatis dari pembelian']
        );

        $stok->decrement('jumlah', (int) $this->qty);
    }
}
