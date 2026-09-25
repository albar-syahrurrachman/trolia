<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function index()
    {
        $categories = ExpenseCategory::fixedCategories();

        return view('admin.expense-category.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.expense-category.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::in(ExpenseCategory::FIXED_NAMES)],
        ], [
            'nama.in' => 'Kategori pengeluaran harus salah satu dari: Isi Ulang GAS, Isi Ulang Galon, Operasional.',
        ]);

        ExpenseCategory::firstOrCreate($validated);

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    public function edit(ExpenseCategory $expenseCategory)
    {
        return view('admin.expense-category.edit', compact('expenseCategory'));
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::in(ExpenseCategory::FIXED_NAMES)],
        ], [
            'nama.in' => 'Kategori pengeluaran harus salah satu dari: Isi Ulang GAS, Isi Ulang Galon, Operasional.',
        ]);

        $expenseCategory->update($validated);

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori pengeluaran berhasil diperbarui.');
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $expenseCategory->delete();

        return redirect()->route('admin.expense-categories.index')->with('success', 'Kategori pengeluaran berhasil dihapus.');
    }
}
