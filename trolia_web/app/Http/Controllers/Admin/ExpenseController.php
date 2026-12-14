<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\StockMovementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->query('category_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $expensesQuery = Expense::with(['category', 'product', 'user'])
            ->when($categoryId, function ($query, $value) {
                $query->where('expense_category_id', $value);
            })
            ->when($startDate, function ($query, $value) {
                $query->whereDate('tanggal', '>=', $value);
            })
            ->when($endDate, function ($query, $value) {
                $query->whereDate('tanggal', '<=', $value);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at');

        $allFilteredExpenses = (clone $expensesQuery)->get();

        $summary = [
            'total' => $allFilteredExpenses->sum('total_pengeluaran'),
            'gas' => $allFilteredExpenses->filter(fn ($expense) => ($expense->category->nama ?? null) === 'Isi Ulang GAS')->sum('total_pengeluaran'),
            'galon' => $allFilteredExpenses->filter(fn ($expense) => ($expense->category->nama ?? null) === 'Isi Ulang Galon')->sum('total_pengeluaran'),
            'operasional' => $allFilteredExpenses->filter(fn ($expense) => ($expense->category->nama ?? null) === 'Operasional')->sum('total_pengeluaran'),
        ];

        $expenses = $expensesQuery->paginate(50)->withQueryString();

        $categories = ExpenseCategory::orderBy('nama')->get();

        return view('admin.expense.index', compact('expenses', 'categories', 'categoryId', 'startDate', 'endDate', 'summary'));
    }

    public function create()
    {
        $categories = ExpenseCategory::orderBy('nama')->get();
        $products = Barang::with('kategori')->orderBy('nama')->get();

        return view('admin.expense.create', compact('categories', 'products'));
    }

    public function store(Request $request, StockMovementService $stockMovementService)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'product_id' => 'nullable|exists:barangs,id',
            'use_product_stock' => 'nullable|boolean',
            'tanggal' => 'required|date',
            'qty' => 'nullable|integer|min:0',
            'total_pengeluaran' => 'required|numeric|min:0',
            'catatan' => [
                'required',
                'string',
            ],
            'bukti_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'catatan.required' => 'Deskripsi pengeluaran wajib diisi.',
        ]);

        $validated = $this->applyRestockFields($request, $validated);

        $validated['input_by'] = auth()->id();

        $uploadedPhoto = null;
        if ($request->hasFile('bukti_foto')) {
            $validated['bukti_foto'] = $request->file('bukti_foto')->store('expense', 'public');
            $uploadedPhoto = $validated['bukti_foto'];
        }

        try {
            DB::transaction(function () use ($validated, $stockMovementService) {
                $expense = Expense::create($validated);

                if ($expense->product_id && $expense->qty) {
                    $stockMovementService->record(
                        (int) $expense->product_id,
                        'masuk',
                        (int) $expense->qty,
                        (int) $expense->input_by,
                        $this->restockDescription($expense),
                    );
                }
            });
        } catch (\Throwable $exception) {
            if ($uploadedPhoto) {
                Storage::disk('public')->delete($uploadedPhoto);
            }
            throw $exception;
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil ditambahkan.');
    }

    public function edit(Expense $expense)
    {
        $expense->load(['category', 'product', 'user']);
        $categories = ExpenseCategory::orderBy('nama')->get();
        $products = Barang::with('kategori')->orderBy('nama')->get();

        return view('admin.expense.edit', compact('expense', 'categories', 'products'));
    }

    public function show(Expense $expense)
    {
        $expense->load(['category', 'product', 'user']);

        return view('admin.expense.show', compact('expense'));
    }

    public function update(Request $request, Expense $expense, StockMovementService $stockMovementService)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'product_id' => 'nullable|exists:barangs,id',
            'use_product_stock' => 'nullable|boolean',
            'tanggal' => 'required|date',
            'qty' => 'nullable|integer|min:0',
            'total_pengeluaran' => 'required|numeric|min:0',
            'catatan' => [
                'required',
                'string',
            ],
            'bukti_foto' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ], [
            'catatan.required' => 'Deskripsi pengeluaran wajib diisi.',
        ]);

        $validated = $this->applyRestockFields($request, $validated);

        if ($request->hasFile('bukti_foto')) {
            $validated['bukti_foto'] = $request->file('bukti_foto')->store('expense', 'public');
        }

        $oldPhoto = $expense->bukti_foto;
        try {
            DB::transaction(function () use ($expense, $validated, $stockMovementService) {
                $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
                $oldProductId = $expense->product_id ? (int) $expense->product_id : null;
                $oldQty = (int) ($expense->qty ?? 0);

                $newProductId = $validated['product_id'] ? (int) $validated['product_id'] : null;
                $newQty = (int) ($validated['qty'] ?? 0);

                if ($oldProductId && $oldQty > 0) {
                    if ($oldProductId === $newProductId) {
                        $difference = $newQty - $oldQty;
                        if ($difference !== 0) {
                            $stockMovementService->record(
                                $oldProductId,
                                $difference > 0 ? 'masuk' : 'keluar',
                                abs($difference),
                                (int) auth()->id(),
                                'Koreksi restock Pengeluaran #' . $expense->id . ': ' . $validated['catatan'],
                            );
                        }
                    } else {
                        $stockMovementService->record(
                            $oldProductId,
                            'keluar',
                            $oldQty,
                            (int) auth()->id(),
                            'Pembatalan restock Pengeluaran #' . $expense->id,
                        );
                    }
                }

                $expense->update($validated);

                if ($newProductId && $newQty > 0 && $oldProductId !== $newProductId) {
                    $stockMovementService->record(
                        $newProductId,
                        'masuk',
                        $newQty,
                        (int) auth()->id(),
                        $this->restockDescription($expense),
                    );
                }
            });
        } catch (\Throwable $exception) {
            if (isset($validated['bukti_foto'])) {
                Storage::disk('public')->delete($validated['bukti_foto']);
            }
            throw $exception;
        }

        if (isset($validated['bukti_foto']) && $oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense, StockMovementService $stockMovementService)
    {
        $photo = $expense->bukti_foto;

        DB::transaction(function () use ($expense, $stockMovementService) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->product_id && $expense->qty) {
                $stockMovementService->record(
                    (int) $expense->product_id,
                    'keluar',
                    (int) $expense->qty,
                    (int) auth()->id(),
                    'Pembatalan restock Pengeluaran #' . $expense->id,
                );
            }
            $expense->delete();
        });

        if ($photo && Storage::disk('public')->exists($photo)) {
            Storage::disk('public')->delete($photo);
        }

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil dihapus.');
    }

    private function applyRestockFields(Request $request, array $validated): array
    {
        if (!$request->boolean('use_product_stock')) {
            $validated['product_id'] = null;
            $validated['qty'] = null;

            return $validated;
        }

        $validatedRestock = $request->validate([
            'product_id' => ['required', 'integer', 'exists:barangs,id'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);
        $category = ExpenseCategory::findOrFail($validated['expense_category_id']);
        $categoryName = mb_strtolower(trim($category->nama));
        $product = Barang::with('kategori')->findOrFail($validatedRestock['product_id']);
        $productKeywords = mb_strtolower(($product->kategori->nama ?? '') . ' ' . $product->nama);
        $expectedKeyword = str_contains($categoryName, 'gas') ? 'gas' : 'galon';

        if (
            !in_array($categoryName, ['isi ulang gas', 'isi ulang galon'], true)
            || !str_contains($productKeywords, $expectedKeyword)
        ) {
            throw ValidationException::withMessages([
                'product_id' => 'Produk restock harus sesuai dengan kategori pengeluaran yang dipilih.',
            ]);
        }

        $validated['product_id'] = (int) $validatedRestock['product_id'];
        $validated['qty'] = (int) $validatedRestock['qty'];

        return $validated;
    }

    private function restockDescription(Expense $expense): string
    {
        return 'Restock dari Pengeluaran #' . $expense->id . ': ' . $expense->catatan;
    }
}
