<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaksi</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
            text-align: center;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: 500;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
        }
        .form-group.error input,
        .form-group.error select,
        .form-group.error textarea {
            border-color: #dc3545;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            text-align: center;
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
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
        .info-text {
            background: #e7f3ff;
            border-left: 4px solid #667eea;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
            color: #004085;
            margin-bottom: 20px;
        }
        .transaction-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        .transaction-info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .transaction-info-row:last-child {
            margin-bottom: 0;
        }
        .transaction-info-label {
            font-weight: 600;
            color: #555;
        }
        .transaction-info-value {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>✏️ Edit Transaksi</h1>

        <div class="transaction-info">
            <div class="transaction-info-row">
                <span class="transaction-info-label">ID Transaksi:</span>
                <span class="transaction-info-value">#{{ $transaction->id }}</span>
            </div>
            <div class="transaction-info-row">
                <span class="transaction-info-label">Dibuat:</span>
                <span class="transaction-info-value">{{ $transaction->created_at->format('d M Y H:i') }}</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Validation Error:</strong>
                <ul style="margin-top: 10px; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="info-text">
            💡 Ubah data transaksi dan klik Simpan untuk menyimpan perubahan
        </div>

        <form method="POST" action="{{ route('transactions.update', $transaction) }}">
            @csrf
            @method('PUT')

            <div class="form-group {{ $errors->has('telegram_user_id') ? 'error' : '' }}">
                <label for="telegram_user_id">👤 User Telegram *</label>
                <select name="telegram_user_id" id="telegram_user_id" required>
                    <option value="">-- Pilih User --</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" {{ $transaction->telegram_user_id == $user->id ? 'selected' : '' }}>
                            {{ $user->first_name }} ({{ $user->telegram_id }})
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('telegram_user_id'))
                    <div class="error-message">{{ $errors->first('telegram_user_id') }}</div>
                @endif
            </div>

            <div class="form-group {{ $errors->has('type') ? 'error' : '' }}">
                <label for="type">📊 Tipe Transaksi *</label>
                <select name="type" id="type" required onchange="updateCategoryOptions()">
                    <option value="">-- Pilih Tipe --</option>
                    <option value="income" {{ $transaction->type == 'income' ? 'selected' : '' }}>💰 Pemasukan</option>
                    <option value="expense" {{ $transaction->type == 'expense' ? 'selected' : '' }}>💸 Pengeluaran</option>
                </select>
                @if ($errors->has('type'))
                    <div class="error-message">{{ $errors->first('type') }}</div>
                @endif
            </div>

            <div class="form-group {{ $errors->has('category_id') ? 'error' : '' }}">
                <label for="category_id">🏷️ Kategori *</label>
                <select name="category_id" id="category_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" data-type="{{ $category->type }}" {{ $transaction->category_id == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('category_id'))
                    <div class="error-message">{{ $errors->first('category_id') }}</div>
                @endif
            </div>

            <div class="form-group {{ $errors->has('amount') ? 'error' : '' }}">
                <label for="amount">💵 Jumlah *</label>
                <input type="number" name="amount" id="amount" placeholder="Contoh: 1000000" value="{{ $transaction->amount }}" required min="0" step="0.01">
                @if ($errors->has('amount'))
                    <div class="error-message">{{ $errors->first('amount') }}</div>
                @endif
            </div>

            <div class="form-group {{ $errors->has('transaction_date') ? 'error' : '' }}">
                <label for="transaction_date">📅 Tanggal Transaksi *</label>
                <input type="date" name="transaction_date" id="transaction_date" value="{{ $transaction->transaction_date->format('Y-m-d') }}" required>
                @if ($errors->has('transaction_date'))
                    <div class="error-message">{{ $errors->first('transaction_date') }}</div>
                @endif
            </div>

            <div class="form-group">
                <label for="description">📝 Deskripsi</label>
                <textarea name="description" id="description" placeholder="Masukkan deskripsi transaksi (opsional)">{{ $transaction->description }}</textarea>
                @if ($errors->has('description'))
                    <div class="error-message">{{ $errors->first('description') }}</div>
                @endif
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-primary">✅ Simpan Perubahan</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-secondary">❌ Batal</a>
            </div>
        </form>
    </div>

    <script>
        function updateCategoryOptions() {
            const typeSelect = document.getElementById('type');
            const categorySelect = document.getElementById('category_id');
            const selectedType = typeSelect.value;

            Array.from(categorySelect.options).forEach(option => {
                if (option.value === '') return;
                const categoryType = option.getAttribute('data-type');
                option.style.display = categoryType === selectedType ? 'block' : 'none';
            });
        }

        document.getElementById('type').addEventListener('change', updateCategoryOptions);

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCategoryOptions();
        });
    </script>
</body>
</html>
