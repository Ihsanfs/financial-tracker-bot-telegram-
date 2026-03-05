<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Category;
use App\Models\TelegramUser;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    /**
     * Tampilkan daftar transaksi
     */
    public function index(Request $request)
    {
        $userId = $request->query('user_id');
        $type = $request->query('type'); // income, expense, atau all

        $query = Transaction::with(['telegramUser', 'category']);

        if ($userId) {
            $query->where('telegram_user_id', $userId);
        }

        if ($type && $type !== 'all') {
            $query->where('type', $type);
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->paginate(20);
        $users = TelegramUser::all();
        $categories = Category::all();

        return view('transactions.index', compact('transactions', 'users', 'categories', 'userId', 'type'));
    }

    /**
     * Form tambah transaksi
     */
    public function create()
    {
        $users = TelegramUser::all();
        $categories = Category::all();
        return view('transactions.create', compact('users', 'categories'));
    }

    /**
     * Simpan transaksi baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'telegram_user_id' => 'required|exists:telegram_users,id',
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        try {
            Transaction::create($validated);
            return redirect()->route('transactions.index')->with('success', '✅ Transaksi berhasil ditambahkan');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Gagal menambahkan transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Form edit transaksi
     */
    public function edit(Transaction $transaction)
    {
        $users = TelegramUser::all();
        $categories = Category::all();
        return view('transactions.edit', compact('transaction', 'users', 'categories'));
    }

    /**
     * Update transaksi
     */
    public function update(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'telegram_user_id' => 'required|exists:telegram_users,id',
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        try {
            $transaction->update($validated);
            return redirect()->route('transactions.index')->with('success', '✅ Transaksi berhasil diperbarui');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Gagal memperbarui transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Hapus transaksi
     */
    public function destroy(Transaction $transaction)
    {
        try {
            $transaction->delete();
            return redirect()->route('transactions.index')->with('success', '✅ Transaksi berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Bulk delete
     */
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return back()->with('error', '❌ Pilih minimal satu transaksi');
        }

        try {
            Transaction::whereIn('id', $ids)->delete();
            return back()->with('success', '✅ ' . count($ids) . ' transaksi berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }
}
