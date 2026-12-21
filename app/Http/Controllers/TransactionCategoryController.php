<?php

namespace App\Http\Controllers;

use App\Models\OperationalExpense;
use App\Models\TransactionCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionCategoryController extends Controller
{
    public function index(): View
    {
        return view('modules.transaction-categories', [
            'pageTitle' => 'Kategori Transaksi',
            'categories' => TransactionCategory::query()
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('transaction_categories', 'name')
                    ->where('company_unit_id', (int) $request->session()->get('company_unit_id')),
            ],
        ]);

        TransactionCategory::query()->create([
            'company_unit_id' => (int) $request->session()->get('company_unit_id'),
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Kategori transaksi berhasil ditambahkan.');
    }

    public function update(Request $request, TransactionCategory $transactionCategory): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('transaction_categories', 'name')
                    ->where('company_unit_id', (int) $request->session()->get('company_unit_id'))
                    ->ignore($transactionCategory->id),
            ],
            'is_active' => ['required', 'boolean'],
        ]);

        $transactionCategory->update([
            'name' => $validated['name'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', 'Kategori transaksi berhasil diperbarui.');
    }

    public function destroy(TransactionCategory $transactionCategory): RedirectResponse
    {
        $hasHistory = OperationalExpense::query()
            ->where('category', $transactionCategory->name)
            ->exists();

        if ($hasHistory) {
            return back()->with('error', 'Kategori yang sudah dipakai pada pengeluaran tidak dapat dihapus. Nonaktifkan kategori tersebut.');
        }

        $transactionCategory->delete();

        return back()->with('success', 'Kategori transaksi berhasil dihapus.');
    }
}
