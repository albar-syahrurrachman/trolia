<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\Pesanan;
use App\Services\PendapatanService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class IncomeController extends Controller
{
    private const CATEGORIES = [
        'Penjualan Gas',
        'Penjualan Galon',
        'Lain-lain',
    ];

    public function __construct(private PendapatanService $pendapatanService)
    {
    }

    public function index(Request $request): View
    {
        $category = $request->query('category');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $sales = $this->pendapatanService
            ->getBreakdown($startDate, $endDate)
            ->map(fn (array $item) => array_merge($item, [
                'kategori' => in_array($item['kategori'], [
                    'Produk Lain',
                    'Ongkir',
                    'Potongan Voucher',
                ], true) ? 'Lain-lain' : $item['kategori'],
                'diinput_oleh' => 'Sistem (Pesanan)',
                'is_manual' => false,
                'id' => null,
            ]));

        $pesananById = Pesanan::with(['user'])
            ->whereIn('id', $sales->pluck('pesanan_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $sales = $sales->map(function (array $item) use ($pesananById) {
            $pesanan = $pesananById->get($item['pesanan_id']);

            return array_merge($item, [
                'tanggal' => $pesanan?->created_at ?? $item['tanggal'],
                'sumber' => $pesanan?->nomor_transaksi ?? $item['sumber'],
                'nama' => $pesanan?->user?->name ?? $pesanan?->nama_pembeli_manual ?? '-',
                'metode' => $pesanan?->metode_pengiriman === 'pickup' ? 'Pickup' : ($pesanan?->metode_pengiriman === 'delivery' ? 'Delivery' : '-'),
                'status' => $pesanan?->status ?? '-',
                'total_harga' => $item['total'],
            ]);
        });

        $manual = Income::with('user')
            ->when($startDate, fn ($query) => $query->whereDate('tanggal', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('tanggal', '<=', $endDate))
            ->get()
            ->map(fn (Income $income) => [
                'tanggal' => $income->tanggal,
                'kategori' => 'Lain-lain',
                'sumber' => '-',
                'keterangan' => $income->catatan,
                'qty' => null,
                'total' => $income->total_pemasukan,
                'diinput_oleh' => $income->user?->name ?? '-',
                'is_manual' => true,
                'id' => $income->id,
                'pesanan_id' => null,
                'nama' => '-',
                'metode' => '-',
                'status' => 'manual',
                'total_harga' => $income->total_pemasukan,
            ]);

        $combined = $sales
            ->concat($manual)
            ->when($category, fn ($items) => $items->where('kategori', $category)->values())
            ->sortByDesc(fn (array $item) => $item['tanggal']?->timestamp ?? 0)
            ->values();

        $summary = [
            'total' => $combined->sum('total'),
            'gas' => $combined->where('kategori', 'Penjualan Gas')->sum('total'),
            'galon' => $combined->where('kategori', 'Penjualan Galon')->sum('total'),
            'lain' => $combined->where('kategori', 'Lain-lain')->sum('total'),
        ];

        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $combined->forPage($page, $perPage)->values(),
            $combined->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
        $paginator->appends($request->query());

        return view('admin.income.index', [
            'pemasukan' => $paginator,
            'category' => $category,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'categories' => self::CATEGORIES,
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        return view('admin.income.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'total_pemasukan' => 'required|numeric|min:0',
            'catatan' => 'required|string',
        ]);

        $validated['input_by'] = auth()->id();
        Income::create($validated);

        return redirect()
            ->route('admin.incomes.index')
            ->with('success', 'Pemasukan berhasil ditambahkan.');
    }

    public function show(Income $income): View
    {
        $income->load('user');

        return view('admin.income.show', compact('income'));
    }

    public function edit(Income $income): View
    {
        return view('admin.income.edit', compact('income'));
    }

    public function update(Request $request, Income $income)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'total_pemasukan' => 'required|numeric|min:0',
            'catatan' => 'required|string',
        ]);

        $income->update($validated);

        return redirect()
            ->route('admin.incomes.index')
            ->with('success', 'Pemasukan berhasil diperbarui.');
    }

    public function destroy(Request $request, Income $income)
    {
        $income->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pemasukan berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('admin.incomes.index')
            ->with('success', 'Pemasukan berhasil dihapus.');
    }
}
