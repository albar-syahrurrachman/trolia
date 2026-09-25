<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Collection;

class PendapatanService
{
    /**
     * Return the order revenue breakdown for completed orders.
     *
     * Product subtotals plus shipping charges minus voucher discounts should
     * decompose each order's total_harga exactly.
     */
    public function getBreakdown(?string $startDate = null, ?string $endDate = null, string|array|null $metode = null, ?string $kategori = null): Collection
    {
        $pesanans = Pesanan::with(['detailPesanan.barang.kategori', 'pembayaran'])
            ->where('status', 'selesai')
            ->when($startDate, fn ($query) => $query->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('created_at', '<=', $endDate))
            ->when($kategori, fn ($query) => $query->whereHas('detailPesanan.barang.kategori', fn ($categoryQuery) => $categoryQuery->where('nama', $kategori)))
            ->when($metode, function ($query) use ($metode) {
                $metodeValues = is_array($metode) ? $metode : [$metode];
                $includePickup = in_array('pickup', $metodeValues, true);
                $paymentMethods = array_values(array_diff($metodeValues, ['pickup']));

                $query->where(function ($orderQuery) use ($paymentMethods, $includePickup) {
                    if ($paymentMethods !== []) {
                        $orderQuery->whereHas('pembayaran', function ($paymentQuery) use ($paymentMethods) {
                            $paymentQuery->whereIn('metode', $paymentMethods);
                        });
                    }

                    if ($includePickup) {
                        $orderQuery->orWhere('metode_pengiriman', 'pickup');
                    }
                });

                if (! $includePickup) {
                    $query->where('metode_pengiriman', '!=', 'pickup');
                }
            })
            ->orderByDesc('created_at')
            ->get();

        return $pesanans->flatMap(function (Pesanan $pesanan) use ($kategori) {
            $details = $pesanan->detailPesanan;
            if ($kategori !== null) {
                $details = $details->filter(fn ($detail) => $detail->barang?->kategori?->nama === $kategori);
            }

            $items = $details->map(function ($detail) use ($pesanan) {
                $productName = mb_strtolower((string) ($detail->barang?->nama ?? ''));

                if (str_contains($productName, 'gas')) {
                    $category = 'Penjualan Gas';
                } elseif (str_contains($productName, 'galon')) {
                    $category = 'Penjualan Galon';
                } else {
                    $category = 'Produk Lain';
                }

                return [
                    'tanggal' => $pesanan->created_at,
                    'kategori' => $category,
                    'sumber' => $pesanan->nomor_transaksi,
                    'keterangan' => $detail->barang?->nama ?? '-',
                    'qty' => (int) $detail->jumlah,
                    'total' => (float) $detail->subtotal,
                    'pesanan_id' => $pesanan->id,
                ];
            });

            if ($kategori === null && (float) $pesanan->ongkir > 0) {
                $items->push([
                    'tanggal' => $pesanan->created_at,
                    'kategori' => 'Ongkir',
                    'sumber' => $pesanan->nomor_transaksi,
                    'keterangan' => 'Ongkir pengiriman',
                    'qty' => null,
                    'total' => (float) $pesanan->ongkir,
                    'pesanan_id' => $pesanan->id,
                ]);
            }

            if ($kategori === null && (float) $pesanan->diskon_voucher > 0) {
                $items->push([
                    'tanggal' => $pesanan->created_at,
                    'kategori' => 'Potongan Voucher',
                    'sumber' => $pesanan->nomor_transaksi,
                    'keterangan' => 'Potongan voucher',
                    'qty' => null,
                    'total' => -1 * (float) $pesanan->diskon_voucher,
                    'pesanan_id' => $pesanan->id,
                ]);
            }

            return $items;
        })->values();
    }

    public function getTotalPendapatan(?string $startDate = null, ?string $endDate = null, string|array|null $metode = null, ?string $kategori = null): float
    {
        return (float) $this->getBreakdown($startDate, $endDate, $metode, $kategori)->sum('total');
    }
}
