<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'product_id' => 'nullable|exists:barangs,id',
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

        if ($request->filled('product_id')) {
            $request->validate([
                'qty' => 'required|integer|min:1',
            ]);
        }

        $validated['input_by'] = auth()->id();

        if ($request->hasFile('bukti_foto')) {
            $validated['bukti_foto'] = $request->file('bukti_foto')->store('expense', 'public');
        }

        Expense::create($validated);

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

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'product_id' => 'nullable|exists:barangs,id',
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

        if ($request->filled('product_id')) {
            $request->validate([
                'qty' => 'required|integer|min:1',
            ]);
        }

        if ($request->hasFile('bukti_foto')) {
            if ($expense->bukti_foto && Storage::disk('public')->exists($expense->bukti_foto)) {
                Storage::disk('public')->delete($expense->bukti_foto);
            }

            $validated['bukti_foto'] = $request->file('bukti_foto')->store('expense', 'public');
        }

        $expense->update($validated);

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->bukti_foto && Storage::disk('public')->exists($expense->bukti_foto)) {
            Storage::disk('public')->delete($expense->bukti_foto);
        }

        $expense->delete();

        return redirect()->route('admin.expenses.index')->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
