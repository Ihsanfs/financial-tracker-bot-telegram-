<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Transaksi</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 30px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: 500;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .controls {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            align-items: center;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            gap: 5px;
            align-items: center;
        }
        .filter-group label {
            font-weight: 600;
            color: #555;
        }
        .filter-group select,
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            color: #666;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .type-income {
            color: #28a745;
            font-weight: 600;
        }
        .type-expense {
            color: #dc3545;
            font-weight: 600;
        }
        .amount {
            font-weight: 600;
            font-size: 15px;
        }
        .actions {
            display: flex;
            gap: 8px;
        }
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        .btn-edit:hover {
            background: #138496;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .checkbox-col {
            width: 50px;
        }
        .select-all {
            cursor: pointer;
        }
        .pagination {
            display: flex;
            gap: 5px;
            margin-top: 20px;
            justify-content: center;
            align-items: center;
        }
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            color: #667eea;
        }
        .pagination a:hover {
            background: #667eea;
            color: white;
        }
        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
            font-size: 16px;
        }
        .bulk-delete-section {
            margin-bottom: 20px;
            display: none;
        }
        .bulk-delete-section.show {
            display: flex;
            gap: 10px;
            align-items: center;
            padding: 10px;
            background: #fff3cd;
            border-radius: 5px;
            border: 1px solid #ffc107;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>💰 Daftar Transaksi</h1>

        @if (session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">❌ {{ session('error') }}</div>
        @endif

        <div class="controls">
            <a href="{{ route('transactions.create') }}" class="btn btn-primary">➕ Tambah Transaksi</a>
            <a href="/" class="btn btn-secondary">🏠 Kembali ke Menu</a>
        </div>

        <div class="filters">
            <form method="GET" action="{{ route('transactions.index') }}" style="display: flex; gap: 10px; flex-wrap: wrap;">
                <div class="filter-group">
                    <label for="user_id">User:</label>
                    <select name="user_id" id="user_id" onchange="this.form.submit()">
                        <option value="">-- Semua User --</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->first_name }} ({{ $user->telegram_id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label for="type">Tipe:</label>
                    <select name="type" id="type" onchange="this.form.submit()">
                        <option value="all" {{ request('type', 'all') == 'all' ? 'selected' : '' }}>-- Semua --</option>
                        <option value="income" {{ request('type') == 'income' ? 'selected' : '' }}>💰 Pemasukan</option>
                        <option value="expense" {{ request('type') == 'expense' ? 'selected' : '' }}>💸 Pengeluaran</option>
                    </select>
                </div>
            </form>
        </div>

        <form id="bulk-delete-form" method="POST" action="{{ route('transactions.bulkDelete') }}" style="margin-top: 20px;">
            @csrf

            <div class="bulk-delete-section" id="bulk-delete-section">
                <span id="selected-count">0 dipilih</span>
                <button type="submit" class="btn btn-danger btn-small" onclick="return confirm('Yakin ingin menghapus transaksi yang dipilih?')">
                    🗑️ Hapus yang Dipilih
                </button>
            </div>

            @if ($transactions->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th class="checkbox-col">
                                <input type="checkbox" class="select-all" id="select-all" onchange="toggleSelectAll(this)">
                            </th>
                            <th>Tanggal</th>
                            <th>User</th>
                            <th>Kategori</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                            <th>Deskripsi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="checkbox-col">
                                    <input type="checkbox" name="ids[]" value="{{ $transaction->id }}" class="transaction-checkbox" onchange="updateSelectedCount()">
                                </td>
                                <td>{{ $transaction->transaction_date->format('d M Y') }}</td>
                                <td>{{ $transaction->telegramUser->first_name ?? 'Unknown' }}</td>
                                <td>{{ $transaction->category->name ?? '-' }}</td>
                                <td>
                                    <span class="type-{{ $transaction->type }}">
                                        {{ $transaction->type === 'income' ? '💰 Pemasukan' : '💸 Pengeluaran' }}
                                    </span>
                                </td>
                                <td class="amount">
                                    {{ $transaction->type === 'income' ? '+' : '-' }}
                                    Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                                </td>
                                <td>{{ $transaction->description ?? '-' }}</td>
                                <td>
                                    <div class="actions">
                                        <a href="{{ route('transactions.edit', $transaction) }}" class="btn btn-small btn-edit">✏️ Edit</a>
                                        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-small btn-delete">🗑️ Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="pagination">
                    {{ $transactions->links('pagination::bootstrap-4') }}
                </div>
            @else
                <div class="no-data">
                    📭 Belum ada transaksi
                </div>
            @endif
        </form>
    </div>

    <script>
        function toggleSelectAll(checkbox) {
            const checkboxes = document.querySelectorAll('.transaction-checkbox');
            checkboxes.forEach(cb => cb.checked = checkbox.checked);
            updateSelectedCount();
        }

        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.transaction-checkbox:checked');
            const count = checkboxes.length;
            const section = document.getElementById('bulk-delete-section');
            const countSpan = document.getElementById('selected-count');

            countSpan.textContent = count + ' dipilih';

            if (count > 0) {
                section.classList.add('show');
            } else {
                section.classList.remove('show');
            }
        }

        document.getElementById('select-all').addEventListener('change', function() {
            this.checked ? this.classList.add('checked') : this.classList.remove('checked');
        });
    </script>
</body>
</html>
