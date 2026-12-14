<?php

namespace App\Imports;

use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\StokBarang;
use App\Services\StockMovementService;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;

class BarangImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure
{
    /** @var Failure[] */
    private array $failures = [];

    public function model(array $row): ?Barang
    {
        $namaKategori = $this->textValue($this->value($row, 'kategori'));

        if ($namaKategori === '') {
            return null;
        }

        $kategori = KategoriBarang::query()
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($namaKategori)])
            ->first()
            ?? KategoriBarang::firstOrCreate(['nama' => $namaKategori]);

        $barang = DB::transaction(function () use ($row, $kategori) {
            $barang = Barang::create([
                'kategori_barang_id' => $kategori->id,
                'nama' => $this->textValue($this->value($row, 'nama_produk', 'nama')),
                'harga' => $this->numberValue($this->value($row, 'harga_bronze', 'harga')),
                'harga_silver' => $this->numberValue($this->value($row, 'harga_silver')),
                'harga_gold' => $this->nullableNumberValue($this->value($row, 'harga_gold')),
                'satuan' => $this->textValue($this->value($row, 'satuan')),
                'merek' => $this->textValue($this->value($row, 'merek')),
                'berat' => $this->textValue($this->value($row, 'berat')),
                'deskripsi' => $this->textValue($this->value($row, 'deskripsi')),
                'is_aktif' => $this->activeValue($this->value($row, 'is_aktif')),
                'foto' => null,
            ]);

            $jumlahStok = $this->integerValue($this->value($row, 'stok'));
            StokBarang::create([
                'barang_id' => $barang->id,
                'jumlah' => 0,
                'keterangan' => 'Dikelola melalui Manajemen Stok',
            ]);

            if ($jumlahStok > 0) {
                app(StockMovementService::class)->record(
                    (int) $barang->id,
                    'masuk',
                    $jumlahStok,
                    (int) auth()->id(),
                    'Stok masuk dari import Excel.',
                );
            }

            return $barang;
        });

        return $barang;
    }

    public function rules(): array
    {
        return [
            'nama_produk' => 'required|string',
            'kategori' => 'required|string',
            'harga_bronze' => 'required|numeric',
            'harga_silver' => 'required|numeric',
            'harga_gold' => 'nullable|numeric',
            'satuan' => 'required|string',
            'stok' => 'required|integer|min:0',
        ];
    }

    public function onFailure(Failure ...$failures): void
    {
        array_push($this->failures, ...$failures);
    }

    /** @return Failure[] */
    public function failures(): array
    {
        return $this->failures;
    }

    private function activeValue(mixed $value): int
    {
        return in_array(mb_strtolower($this->textValue($value)), ['1', 'aktif', 'ya', 'true'], true) ? 1 : 0;
    }

    private function integerValue(mixed $value): int
    {
        return $this->isBlank($value) ? 0 : (int) round($this->numberValue($value));
    }

    private function numberValue(mixed $value): float
    {
        if ($this->isBlank($value)) {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $normalized = str_replace(',', '', trim((string) $value));

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    private function nullableNumberValue(mixed $value): ?float
    {
        return $this->isBlank($value) ? null : $this->numberValue($value);
    }

    private function textValue(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    private function value(array $row, string $key, ?string $legacyKey = null): mixed
    {
        if (array_key_exists($key, $row)) {
            return $row[$key];
        }

        return $legacyKey !== null ? ($row[$legacyKey] ?? null) : null;
    }
}